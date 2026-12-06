<?php

declare(strict_types=1);

namespace App\Pricing\Application;

use App\Shared\Domain\Money;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Symfony\Component\Uid\Uuid;

/**
 * Effective prices: a customer group that has its own prices for a variant uses only
 * those, otherwise the default prices apply. Within that set the tier with the highest
 * minimum quantity not exceeding the ordered quantity wins (tier/"Staffel" prices).
 */
final readonly class PriceResolver
{
    public function __construct(private Connection $connection)
    {
    }

    /**
     * @param list<Uuid>         $variantIds
     * @param array<string, int> $quantities RFC 4122 variant id => quantity (default 1)
     *
     * @return array<string, array{amount: Money, compareAt: ?Money, tiers: list<array{minQuantity: int, amount: Money}>}>
     */
    public function resolve(array $variantIds, ?Uuid $groupId = null, array $quantities = []): array
    {
        if ([] === $variantIds) {
            return [];
        }
        /** @var list<array{variant_id: string, customer_group_id: ?string, min_quantity: int|string, price_amount: int|string, price_currency: string, compare_at_amount: int|string|null}> $rows */
        $rows = $this->connection->fetchAllAssociative(
            'SELECT variant_id, customer_group_id, min_quantity, price_amount, price_currency, compare_at_amount FROM price
              WHERE variant_id IN (:ids) AND (customer_group_id IS NULL OR customer_group_id = :group)
              ORDER BY min_quantity ASC',
            ['ids' => array_map(static fn (Uuid $id): string => $id->toBinary(), $variantIds), 'group' => $groupId?->toBinary() ?? ''],
            ['ids' => ArrayParameterType::BINARY],
        );

        /** @var array<string, array{default?: list<array<string, mixed>>, group?: list<array<string, mixed>>}> $byVariant */
        $byVariant = [];
        foreach ($rows as $row) {
            $set = null === $row['customer_group_id'] ? 'default' : 'group';
            $byVariant[Uuid::fromBinary($row['variant_id'])->toRfc4122()][$set][] = $row;
        }

        $result = [];
        foreach ($byVariant as $variantId => $sets) {
            $set = $sets['group'] ?? $sets['default'] ?? [];
            $quantity = max(1, $quantities[$variantId] ?? 1);
            $chosen = null;
            $tiers = [];
            foreach ($set as $row) {
                $amount = Money::ofMinor((int) $row['price_amount'], $row['price_currency']);
                $tiers[] = ['minQuantity' => (int) $row['min_quantity'], 'amount' => $amount];
                if ((int) $row['min_quantity'] <= $quantity) {
                    $chosen = $row;
                }
            }
            $chosen ??= $set[0] ?? null;
            if (null === $chosen) {
                continue;
            }
            $amount = Money::ofMinor((int) $chosen['price_amount'], $chosen['price_currency']);
            $compareAt = null !== $chosen['compare_at_amount'] && (int) $chosen['compare_at_amount'] > $amount->amount()
                ? Money::ofMinor((int) $chosen['compare_at_amount'], $chosen['price_currency'])
                : null;
            $result[$variantId] = ['amount' => $amount, 'compareAt' => $compareAt, 'tiers' => \count($tiers) > 1 ? $tiers : []];
        }

        return $result;
    }
}
