<?php

declare(strict_types=1);

namespace App\Inventory\Application;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Symfony\Component\Uid\Uuid;

/**
 * Read side of the Inventory module (public API for other modules).
 */
final readonly class StockQuery
{
    public function __construct(private Connection $connection)
    {
    }

    /**
     * Available quantity per variant; null = not tracked (always available).
     * Variants without a stock item count as tracked with 0 available.
     *
     * @param list<Uuid> $variantIds
     *
     * @return array<string, int|null> keyed by RFC 4122 variant id
     */
    public function availableForVariants(array $variantIds): array
    {
        if ([] === $variantIds) {
            return [];
        }

        $result = [];
        foreach ($variantIds as $id) {
            $result[$id->toRfc4122()] = 0;
        }

        /** @var list<array{variant_id: string, on_hand: int|string, reserved: int|string, tracked: int|string|bool}> $rows */
        $rows = $this->connection->fetchAllAssociative(
            'SELECT variant_id, on_hand, reserved, tracked FROM stock_item WHERE variant_id IN (:ids)',
            ['ids' => array_map(static fn (Uuid $id): string => $id->toBinary(), $variantIds)],
            ['ids' => ArrayParameterType::BINARY],
        );
        foreach ($rows as $row) {
            $result[Uuid::fromBinary($row['variant_id'])->toRfc4122()] = (bool) $row['tracked']
                ? max(0, (int) $row['on_hand'] - (int) $row['reserved'])
                : null;
        }

        return $result;
    }

    public function availableFor(Uuid $variantId): ?int
    {
        $result = $this->availableForVariants([$variantId]);

        return \array_key_exists($variantId->toRfc4122(), $result) ? $result[$variantId->toRfc4122()] : 0;
    }
}
