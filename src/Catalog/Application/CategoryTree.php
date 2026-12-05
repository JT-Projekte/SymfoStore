<?php

declare(strict_types=1);

namespace App\Catalog\Application;

use Doctrine\DBAL\Connection;
use Symfony\Component\Uid\Uuid;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

/**
 * Maintains the category closure table and serves the (cached) navigation tree.
 * Categories are few, so the closure table is simply rebuilt from the parent
 * pointers whenever the tree changes.
 */
final readonly class CategoryTree
{
    private const string NAV_CACHE_KEY = 'catalog.navigation.%s';

    public function __construct(
        private Connection $connection,
        private CacheInterface $cache,
    ) {
    }

    public function rebuild(): void
    {
        /** @var list<array{id: string, parent_id: string|null}> $rows */
        $rows = $this->connection->fetchAllAssociative('SELECT id, parent_id FROM category');
        $parents = [];
        foreach ($rows as $row) {
            $parents[$row['id']] = $row['parent_id'];
        }

        $this->connection->transactional(static function (Connection $connection) use ($parents): void {
            $connection->executeStatement('DELETE FROM category_closure');
            foreach (array_keys($parents) as $id) {
                $depth = 0;
                $seen = [];
                for ($node = $id; null !== $node && !isset($seen[$node]); $node = $parents[$node] ?? null) {
                    $seen[$node] = true;
                    $connection->insert('category_closure', ['ancestor_id' => $node, 'descendant_id' => $id, 'depth' => $depth++]);
                }
            }
        });

        $this->invalidateNavigation();
    }

    /**
     * @return list<string> binary ids of the category and all its descendants
     */
    public function subtreeIds(Uuid $categoryId): array
    {
        /** @var list<string> $ids */
        $ids = $this->connection->fetchFirstColumn(
            'SELECT descendant_id FROM category_closure WHERE ancestor_id = ?',
            [$categoryId->toBinary()],
        );

        return [] === $ids ? [$categoryId->toBinary()] : $ids;
    }

    /**
     * Two-level navigation tree for the storefront header (cached per locale).
     *
     * @return list<array{id: string, name: string, slug: string, children: list<array{id: string, name: string, slug: string}>}>
     */
    public function navigation(string $locale): array
    {
        return $this->cache->get(\sprintf(self::NAV_CACHE_KEY, $locale), function (ItemInterface $item) use ($locale): array {
            $item->expiresAfter(3600);
            if ($this->cache instanceof TagAwareCacheInterface) {
                $item->tag('catalog.navigation');
            }

            /** @var list<array{id: string, parent_id: string|null, name: string|null, slug: string|null, fallback_name: string|null, fallback_slug: string|null}> $rows */
            $rows = $this->connection->fetchAllAssociative(
                'SELECT c.id, c.parent_id, t.name, t.slug, f.name AS fallback_name, f.slug AS fallback_slug
                   FROM category c
              LEFT JOIN category_translation t ON t.category_id = c.id AND t.locale = :locale
              LEFT JOIN category_translation f ON f.category_id = c.id AND f.locale = :fallback
                  WHERE c.active = 1 AND c.show_in_navigation = 1
               ORDER BY c.position, COALESCE(t.name, f.name)',
                ['locale' => $locale, 'fallback' => 'de'],
            );

            $nodes = [];
            foreach ($rows as $row) {
                $nodes[$row['id']] = [
                    'id' => Uuid::fromBinary($row['id'])->toRfc4122(),
                    'parent' => $row['parent_id'],
                    'name' => (string) ($row['name'] ?? $row['fallback_name']),
                    'slug' => (string) ($row['slug'] ?? $row['fallback_slug']),
                ];
            }

            $tree = [];
            foreach ($nodes as $binaryId => $node) {
                if (null !== $node['parent']) {
                    continue;
                }
                $children = [];
                foreach ($nodes as $child) {
                    if ($child['parent'] === $binaryId) {
                        $children[] = ['id' => $child['id'], 'name' => $child['name'], 'slug' => $child['slug']];
                    }
                }
                $tree[] = ['id' => $node['id'], 'name' => $node['name'], 'slug' => $node['slug'], 'children' => $children];
            }

            return $tree;
        });
    }

    public function invalidateNavigation(): void
    {
        foreach (['de', 'en', 'fr'] as $locale) {
            $this->cache->delete(\sprintf(self::NAV_CACHE_KEY, $locale));
        }
    }
}
