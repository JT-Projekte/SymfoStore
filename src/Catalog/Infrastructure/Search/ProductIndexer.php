<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\Search;

use App\Catalog\Domain\Category;
use App\Catalog\Domain\Product;
use App\Catalog\Domain\ProductVariant;
use App\Settings\Application\ShopSettingsProvider;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Keeps the Meilisearch indexes (one per language) in sync with the catalog.
 */
final readonly class ProductIndexer
{
    private const array SETTINGS = [
        'searchableAttributes' => ['name', 'skus', 'eans', 'manufacturer', 'categories', 'shortDescription', 'description'],
        'displayedAttributes' => ['id', 'name'],
    ];

    public function __construct(
        private MeilisearchClient $client,
        private EntityManagerInterface $em,
        private ShopSettingsProvider $settings,
    ) {
    }

    /**
     * @param list<string> $productIds RFC 4122
     */
    public function index(array $productIds): void
    {
        if (!$this->client->isEnabled() || [] === $productIds) {
            return;
        }
        foreach ($this->settings->get()->enabledLocales as $locale) {
            $documents = [];
            $deleted = [];
            foreach ($productIds as $id) {
                $product = $this->em->find(Product::class, Uuid::fromString($id));
                if ($product instanceof Product && $product->isActive() && !$product->getActiveVariants()->isEmpty()) {
                    $documents[] = $this->document($product, $locale);
                } else {
                    $deleted[] = $id;
                }
            }
            $index = '/indexes/'.$this->client->indexName($locale);
            if ([] !== $documents) {
                $this->client->request('POST', $index.'/documents?primaryKey=id', $documents);
            }
            if ([] !== $deleted) {
                $this->client->request('POST', $index.'/documents/delete-batch', $deleted);
            }
        }
    }

    /**
     * Rebuilds all indexes from scratch.
     *
     * @return int number of products per language
     */
    public function reindexAll(): int
    {
        $ids = array_map(static fn (Product $p): string => $p->getId()->toRfc4122(), $this->em->getRepository(Product::class)->findBy(['active' => true]));
        foreach ($this->settings->get()->enabledLocales as $locale) {
            $index = '/indexes/'.$this->client->indexName($locale);
            try {
                $this->client->request('DELETE', $index);
            } catch (\Throwable) {
                // index did not exist yet
            }
            $this->client->request('POST', '/indexes', ['uid' => $this->client->indexName($locale), 'primaryKey' => 'id']);
            $this->client->request('PATCH', $index.'/settings', self::SETTINGS);
        }
        foreach (array_chunk($ids, 200) as $chunk) {
            $this->index($chunk);
            $this->em->clear();
        }

        return \count($ids);
    }

    /**
     * @return array<string, mixed>
     */
    private function document(Product $product, string $locale): array
    {
        $translation = $product->translation($locale);
        $plain = static fn (?string $html): string => trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) preg_replace('/<[^>]+>/', ' $0', (string) $html)), \ENT_QUOTES | \ENT_HTML5, 'UTF-8')));
        $variants = $product->getActiveVariants()->toArray();

        return [
            'id' => $product->getId()->toRfc4122(),
            'name' => $product->getName($locale),
            'shortDescription' => $plain($translation?->getShortDescription()),
            'description' => mb_substr($plain($translation?->getDescription()), 0, 5000),
            'manufacturer' => $product->getManufacturer()?->getName(),
            'categories' => array_values(array_map(static fn (Category $c): string => $c->getName($locale), $product->getCategories()->toArray())),
            'skus' => array_values(array_map(static fn (ProductVariant $v): string => $v->getSku(), $variants)),
            'eans' => array_values(array_filter(array_map(static fn (ProductVariant $v): ?string => $v->getEan(), $variants))),
        ];
    }
}
