<?php

declare(strict_types=1);

namespace App\Catalog\Application\Query;

use App\Inventory\Application\StockQuery;
use App\Pricing\Application\LowestPriceQuery;
use App\Pricing\Application\PriceResolver;
use App\Pricing\Application\PricingContext;
use App\Settings\Application\ShopSettingsProvider;
use App\Shared\Domain\Money;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Symfony\Component\Uid\Uuid;

/**
 * Listing read model (category pages, search, home). Fixed number of queries per page,
 * independent of the page size – no N+1. Prices and stock come from the Pricing and
 * Inventory modules' public query services; filtering/sorting by price joins the price
 * table directly (read models may join across module tables, see ADR 0005).
 */
final readonly class ProductListingQuery
{
    public function __construct(
        private Connection $connection,
        private PriceResolver $priceResolver,
        private StockQuery $stockQuery,
        private PricingContext $pricingContext,
        private ShopSettingsProvider $settings,
        private LowestPriceQuery $lowestPrices,
    ) {
    }

    public function find(ProductListingCriteria $criteria): ProductListing
    {
        [$where, $params, $types] = $this->buildWhere($criteria);

        $from = 'FROM product p
            LEFT JOIN product_translation t ON t.product_id = p.id AND t.locale = :locale
            LEFT JOIN product_translation tf ON tf.product_id = p.id AND tf.locale = :fallback
            LEFT JOIN (
                SELECT v.product_id, MIN(pr.price_amount) AS min_price
                  FROM product_variant v
                  JOIN price pr ON pr.variant_id = v.id AND pr.customer_group_id IS NULL AND pr.min_quantity = 1
                 WHERE v.active = 1
              GROUP BY v.product_id
            ) mp ON mp.product_id = p.id';

        $total = (int) $this->connection->fetchOne('SELECT COUNT(*) '.$from.' WHERE '.$where, $params, $types);
        if (0 === $total) {
            return new ProductListing([], 0, $criteria->page, $criteria->perPage);
        }

        $orderBy = match ($criteria->sort) {
            'price_asc' => 'mp.min_price IS NULL, mp.min_price ASC, p.id',
            'price_desc' => 'mp.min_price DESC, p.id',
            'name' => 'COALESCE(t.name, tf.name) ASC, p.id',
            'newest' => 'p.created_at DESC, p.id',
            default => null !== $criteria->searchTerm
                ? 'relevance DESC, p.featured DESC, p.created_at DESC'
                : 'p.featured DESC, p.created_at DESC, p.id',
        };

        $relevance = null !== $criteria->searchTerm
            ? 'MATCH(t.name, t.short_description, t.description) AGAINST (:term IN BOOLEAN MODE) + MATCH(tf.name, tf.short_description, tf.description) AGAINST (:term IN BOOLEAN MODE)'
            : '0';

        /** @var list<array{id: string, name: string|null, slug: string|null, short_description: string|null, type: string, tax_class_id: string|null, created_at: string, manufacturer: string|null, category_slug: string|null}> $rows */
        $rows = $this->connection->fetchAllAssociative(
            'SELECT p.id, p.type, p.tax_class_id, p.created_at, COALESCE(t.name, tf.name) AS name, COALESCE(t.slug, tf.slug) AS slug,
                    COALESCE(t.short_description, tf.short_description) AS short_description,
                    m.name AS manufacturer,
                    (SELECT COALESCE(ct.slug, ctf.slug)
                       FROM category c
                  LEFT JOIN category_translation ct ON ct.category_id = c.id AND ct.locale = :locale
                  LEFT JOIN category_translation ctf ON ctf.category_id = c.id AND ctf.locale = :fallback
                      WHERE c.id = COALESCE(p.main_category_id, (SELECT pc2.category_id FROM product_category pc2 WHERE pc2.product_id = p.id LIMIT 1))
                    ) AS category_slug,
                    '.$relevance.' AS relevance
             '.$from.'
             LEFT JOIN manufacturer m ON m.id = p.manufacturer_id
             WHERE '.$where.'
             ORDER BY '.$orderBy.'
             LIMIT '.$criteria->perPage.' OFFSET '.$criteria->offset(),
            $params,
            $types,
        );

        return new ProductListing($this->hydrate($rows), $total, $criteria->page, $criteria->perPage);
    }

    /**
     * @param list<string> $productIds RFC 4122 ids, in the desired order
     *
     * @return list<ProductCard>
     */
    public function cardsByIds(array $productIds, string $locale): array
    {
        if ([] === $productIds) {
            return [];
        }
        $criteria = new ProductListingCriteria($locale);
        $criteria->perPage = \count($productIds);
        [$where, $params, $types] = $this->buildWhere($criteria);
        $params['only'] = array_map(static fn (string $id): string => Uuid::fromString($id)->toBinary(), $productIds);
        $types['only'] = ArrayParameterType::BINARY;

        /** @var list<array{id: string, name: string|null, slug: string|null, short_description: string|null, type: string, tax_class_id: string|null, created_at: string, manufacturer: string|null, category_slug: string|null}> $rows */
        $rows = $this->connection->fetchAllAssociative(
            'SELECT p.id, p.type, p.tax_class_id, p.created_at, COALESCE(t.name, tf.name) AS name, COALESCE(t.slug, tf.slug) AS slug,
                    COALESCE(t.short_description, tf.short_description) AS short_description, m.name AS manufacturer,
                    (SELECT COALESCE(ct.slug, ctf.slug) FROM category c
                  LEFT JOIN category_translation ct ON ct.category_id = c.id AND ct.locale = :locale
                  LEFT JOIN category_translation ctf ON ctf.category_id = c.id AND ctf.locale = :fallback
                      WHERE c.id = COALESCE(p.main_category_id, (SELECT pc2.category_id FROM product_category pc2 WHERE pc2.product_id = p.id LIMIT 1))) AS category_slug
               FROM product p
          LEFT JOIN product_translation t ON t.product_id = p.id AND t.locale = :locale
          LEFT JOIN product_translation tf ON tf.product_id = p.id AND tf.locale = :fallback
          LEFT JOIN manufacturer m ON m.id = p.manufacturer_id
              WHERE '.$where.' AND p.id IN (:only)',
            $params,
            $types,
        );

        $cards = [];
        foreach ($this->hydrate($rows) as $card) {
            $cards[$card->id] = $card;
        }

        return array_values(array_filter(array_map(static fn (string $id): ?ProductCard => $cards[$id] ?? null, $productIds)));
    }

    /**
     * @return array{0: string, 1: array<string, mixed>, 2: array<string, ArrayParameterType>}
     */
    private function buildWhere(ProductListingCriteria $criteria): array
    {
        $conditions = ['p.active = 1', 'p.deleted_at IS NULL', 'EXISTS (SELECT 1 FROM product_variant av WHERE av.product_id = p.id AND av.active = 1)'];
        $params = ['locale' => $criteria->locale, 'fallback' => 'de'];
        $types = [];

        if (null !== $criteria->categoryIds) {
            $conditions[] = 'EXISTS (SELECT 1 FROM product_category pc WHERE pc.product_id = p.id AND pc.category_id IN (:categories))';
            $params['categories'] = $criteria->categoryIds;
            $types['categories'] = ArrayParameterType::BINARY;
        }

        if (null !== $criteria->searchTerm) {
            $conditions[] = '(MATCH(t.name, t.short_description, t.description) AGAINST (:term IN BOOLEAN MODE)
                OR MATCH(tf.name, tf.short_description, tf.description) AGAINST (:term IN BOOLEAN MODE)
                OR EXISTS (SELECT 1 FROM product_variant sv WHERE sv.product_id = p.id AND sv.sku = :sku))';
            $params['term'] = self::booleanModeTerm($criteria->searchTerm);
            $params['sku'] = $criteria->searchTerm;
        }

        $i = 0;
        foreach ($criteria->propertyFilters as $valueIds) {
            if ([] === $valueIds) {
                continue;
            }
            $key = 'f'.$i++;
            $conditions[] = \sprintf(
                '(EXISTS (SELECT 1 FROM product_property_value ppv WHERE ppv.product_id = p.id AND ppv.property_value_id IN (:%1$s))
                  OR EXISTS (SELECT 1 FROM product_variant fv JOIN product_variant_option fo ON fo.product_variant_id = fv.id
                              WHERE fv.product_id = p.id AND fv.active = 1 AND fo.property_value_id IN (:%1$s)))',
                $key,
            );
            $params[$key] = array_map(static fn (Uuid $id): string => $id->toBinary(), $valueIds);
            $types[$key] = ArrayParameterType::BINARY;
        }

        if ($criteria->manufacturerId instanceof Uuid) {
            $conditions[] = 'p.manufacturer_id = :manufacturer';
            $params['manufacturer'] = $criteria->manufacturerId->toBinary();
        }
        if (null !== $criteria->priceMin) {
            $conditions[] = 'mp.min_price >= :priceMin';
            $params['priceMin'] = $criteria->priceMin;
        }
        if (null !== $criteria->priceMax) {
            $conditions[] = 'mp.min_price <= :priceMax';
            $params['priceMax'] = $criteria->priceMax;
        }
        if ($criteria->featuredOnly) {
            $conditions[] = 'p.featured = 1';
        }

        return [implode(' AND ', $conditions), $params, $types];
    }

    /**
     * @param list<array{id: string, name: string|null, slug: string|null, short_description: string|null, type: string, tax_class_id: string|null, created_at: string, manufacturer: string|null, category_slug: string|null}> $rows
     *
     * @return list<ProductCard>
     */
    private function hydrate(array $rows): array
    {
        if ([] === $rows) {
            return [];
        }
        $productIds = array_map(static fn (array $r): string => $r['id'], $rows);

        // Cover images (first media by position).
        /** @var list<array{product_id: string, path: string, alt: string|null}> $mediaRows */
        $mediaRows = $this->connection->fetchAllAssociative(
            'SELECT pm.product_id, m.path, m.alt FROM product_media pm JOIN media m ON m.id = pm.media_id
              WHERE pm.product_id IN (:ids) ORDER BY pm.position ASC',
            ['ids' => $productIds],
            ['ids' => ArrayParameterType::BINARY],
        );
        $covers = [];
        foreach ($mediaRows as $row) {
            $covers[$row['product_id']] ??= $row;
        }

        // Active variants → prices and stock.
        /** @var list<array{id: string, product_id: string}> $variantRows */
        $variantRows = $this->connection->fetchAllAssociative(
            'SELECT id, product_id FROM product_variant WHERE active = 1 AND product_id IN (:ids)',
            ['ids' => $productIds],
            ['ids' => ArrayParameterType::BINARY],
        );
        $variantsByProduct = [];
        $variantUuids = [];
        foreach ($variantRows as $row) {
            $uuid = Uuid::fromBinary($row['id']);
            $variantUuids[] = $uuid;
            $variantsByProduct[$row['product_id']][] = $uuid->toRfc4122();
        }
        $prices = $this->priceResolver->resolve($variantUuids, $this->pricingContext->groupId());
        $stock = $this->stockQuery->availableForVariants($variantUuids);
        $taxRates = $this->taxRatesByClass();

        $cards = [];
        foreach ($rows as $row) {
            $min = null;
            $minVariant = null;
            $compareAt = null;
            $distinct = [];
            $inStock = false;
            foreach ($variantsByProduct[$row['id']] ?? [] as $variantId) {
                $available = \array_key_exists($variantId, $stock) ? $stock[$variantId] : 0;
                $inStock = $inStock || null === $available || $available > 0;
                $price = $prices[$variantId] ?? null;
                if (null === $price) {
                    continue;
                }
                $distinct[$price['amount']->amount()] = true;
                if (null === $min || $price['amount']->isLessThan($min)) {
                    $min = $price['amount'];
                    $minVariant = $variantId;
                    $compareAt = $price['compareAt'];
                }
            }

            $cover = $covers[$row['id']] ?? null;
            $cards[] = new ProductCard(
                id: Uuid::fromBinary($row['id'])->toRfc4122(),
                name: (string) $row['name'],
                slug: (string) $row['slug'],
                categorySlug: (string) ($row['category_slug'] ?? 'p'),
                shortDescription: $row['short_description'],
                imagePath: $cover['path'] ?? null,
                imageAlt: $cover['alt'] ?? null,
                price: $min instanceof Money ? $min : null,
                compareAtPrice: $compareAt,
                // § 11 PAngV: a price reduction is shown together with the lowest price of the last 30 days.
                isNew: new \DateTimeImmutable($row['created_at']) > new \DateTimeImmutable('-30 days'),
                lowestPrice: $compareAt instanceof Money && null !== $minVariant ? $this->lowestPrices->lowestPrice(Uuid::fromString($minVariant), $compareAt->currency()) : null,
                priceFrom: \count($distinct) > 1,
                inStock: $inStock,
                manufacturer: $row['manufacturer'],
                type: $row['type'],
                taxRate: null === $row['tax_class_id'] ? 0 : ($taxRates[$row['tax_class_id']] ?? 0),
            );
        }

        return $cards;
    }

    /**
     * @return array<string, int> binary tax class id => rate in basis points for the shop country
     */
    private function taxRatesByClass(): array
    {
        $settings = $this->settings->get();
        if ($settings->smallBusiness) {
            return [];
        }
        $rates = [];
        foreach ($this->connection->fetchAllAssociative('SELECT tax_class_id, rate_basis_points FROM tax_rate WHERE country_code = ?', [$settings->countryCode]) as $row) {
            $rates[(string) $row['tax_class_id']] = (int) $row['rate_basis_points'];
        }

        return $rates;
    }

    /**
     * Turns user input into a safe MySQL boolean-mode query: every word must match as prefix.
     */
    public static function booleanModeTerm(string $input): string
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($input), -1, \PREG_SPLIT_NO_EMPTY) ?: [];
        $words = array_filter($words, static fn (string $w): bool => mb_strlen($w) >= 2);

        return implode(' ', array_map(static fn (string $w): string => '+'.$w.'*', \array_slice(array_values($words), 0, 8)));
    }
}
