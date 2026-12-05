<?php

declare(strict_types=1);

namespace App\Catalog\Application\Query;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Symfony\Component\Uid\Uuid;

/**
 * Available filter options (filterable property values, manufacturers, price range)
 * for a set of categories.
 */
final readonly class FilterFacetQuery
{
    public function __construct(private Connection $connection)
    {
    }

    /**
     * @param list<string>|null $categoryIds binary ids
     *
     * @return array{
     *     properties: list<array{code: string, name: string, type: string, values: list<array{id: string, value: string, color: string|null, count: int}>}>,
     *     manufacturers: list<array{id: string, name: string, count: int}>,
     *     price: array{min: int, max: int}|null
     * }
     */
    public function facets(?array $categoryIds, string $locale): array
    {
        $categoryCondition = '';
        $params = ['locale' => $locale, 'fallback' => 'de'];
        $types = [];
        if (null !== $categoryIds) {
            $categoryCondition = 'AND EXISTS (SELECT 1 FROM product_category pc WHERE pc.product_id = p.id AND pc.category_id IN (:categories))';
            $params['categories'] = $categoryIds;
            $types['categories'] = ArrayParameterType::BINARY;
        }

        /** @var list<array{value_id: string, color_hex: string|null, code: string, type: string, prop_name: string|null, value: string|null, cnt: int|string}> $rows */
        $rows = $this->connection->fetchAllAssociative(
            'SELECT pv.id AS value_id, pv.color_hex, pr.code, pr.type,
                    COALESCE(pt.name, ptf.name, pr.code) AS prop_name,
                    COALESCE(vt.value, vtf.value) AS value,
                    COUNT(DISTINCT p.id) AS cnt
               FROM product p
               JOIN (
                    SELECT ppv.product_id, ppv.property_value_id FROM product_property_value ppv
                    UNION
                    SELECT v.product_id, o.property_value_id FROM product_variant_option o
                      JOIN product_variant v ON v.id = o.product_variant_id AND v.active = 1
               ) x ON x.product_id = p.id
               JOIN property_value pv ON pv.id = x.property_value_id
               JOIN property pr ON pr.id = pv.property_id AND pr.filterable = 1
          LEFT JOIN property_translation pt ON pt.property_id = pr.id AND pt.locale = :locale
          LEFT JOIN property_translation ptf ON ptf.property_id = pr.id AND ptf.locale = :fallback
          LEFT JOIN property_value_translation vt ON vt.property_value_id = pv.id AND vt.locale = :locale
          LEFT JOIN property_value_translation vtf ON vtf.property_value_id = pv.id AND vtf.locale = :fallback
              WHERE p.active = 1 AND p.deleted_at IS NULL '.$categoryCondition.'
           GROUP BY pv.id, pv.color_hex, pr.code, pr.type, pr.position, pv.position, prop_name, value
           ORDER BY pr.position, pr.code, pv.position, value',
            $params,
            $types,
        );

        $properties = [];
        foreach ($rows as $row) {
            $properties[$row['code']] ??= ['code' => $row['code'], 'name' => (string) $row['prop_name'], 'type' => $row['type'], 'values' => []];
            $properties[$row['code']]['values'][] = [
                'id' => Uuid::fromBinary($row['value_id'])->toRfc4122(),
                'value' => (string) $row['value'],
                'color' => $row['color_hex'],
                'count' => (int) $row['cnt'],
            ];
        }

        /** @var list<array{id: string, name: string, cnt: int|string}> $manufacturerRows */
        $manufacturerRows = $this->connection->fetchAllAssociative(
            'SELECT m.id, m.name, COUNT(*) AS cnt FROM product p JOIN manufacturer m ON m.id = p.manufacturer_id AND m.active = 1
              WHERE p.active = 1 AND p.deleted_at IS NULL '.$categoryCondition.'
           GROUP BY m.id, m.name ORDER BY m.name',
            $params,
            $types,
        );

        /** @var array{min_price: int|string|null, max_price: int|string|null}|false $price */
        $price = $this->connection->fetchAssociative(
            'SELECT MIN(pr.price_amount) AS min_price, MAX(pr.price_amount) AS max_price
               FROM product p JOIN product_variant v ON v.product_id = p.id AND v.active = 1
               JOIN price pr ON pr.variant_id = v.id AND pr.customer_group_id IS NULL AND pr.min_quantity = 1
              WHERE p.active = 1 AND p.deleted_at IS NULL '.$categoryCondition,
            $params,
            $types,
        );

        return [
            'properties' => array_values($properties),
            'manufacturers' => array_map(static fn (array $r): array => ['id' => Uuid::fromBinary($r['id'])->toRfc4122(), 'name' => $r['name'], 'count' => (int) $r['cnt']], $manufacturerRows),
            'price' => false !== $price && null !== $price['min_price'] ? ['min' => (int) $price['min_price'], 'max' => (int) $price['max_price']] : null,
        ];
    }
}
