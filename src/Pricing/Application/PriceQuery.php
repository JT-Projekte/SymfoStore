<?php

declare(strict_types=1);

namespace App\Pricing\Application;

use App\Catalog\Domain\ProductVariant;
use App\Pricing\Domain\Price;
use App\Shared\Domain\Money;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Read side of the Pricing module (public API for other modules).
 */
final readonly class PriceQuery
{
    public function __construct(
        private EntityManagerInterface $em,
        private Connection $connection,
    ) {
    }

    public function defaultPriceFor(ProductVariant $variant): ?Price
    {
        foreach ($this->em->getUnitOfWork()->getScheduledEntityInsertions() as $entity) {
            if ($entity instanceof Price && $entity->getVariant() === $variant && $entity->isDefault()) {
                return $entity;
            }
        }

        return $this->em->createQueryBuilder()
            ->select('p')
            ->from(Price::class, 'p')
            ->where('p.variant = :variant')
            ->andWhere('p.customerGroup IS NULL')
            ->andWhere('p.minQuantity = 1')
            ->setParameter('variant', $variant->getId(), 'uuid')
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Default prices of many variants in one query.
     *
     * @param list<Uuid> $variantIds
     *
     * @return array<string, array{amount: Money, compareAt: ?Money}> keyed by RFC 4122 variant id
     */
    public function defaultPricesForVariants(array $variantIds): array
    {
        if ([] === $variantIds) {
            return [];
        }

        /** @var list<array{variant_id: string, price_amount: int|string, price_currency: string, compare_at_amount: int|string|null}> $rows */
        $rows = $this->connection->fetchAllAssociative(
            'SELECT variant_id, price_amount, price_currency, compare_at_amount FROM price
              WHERE customer_group_id IS NULL AND min_quantity = 1 AND variant_id IN (:ids)',
            ['ids' => array_map(static fn (Uuid $id): string => $id->toBinary(), $variantIds)],
            ['ids' => ArrayParameterType::BINARY],
        );

        $prices = [];
        foreach ($rows as $row) {
            $amount = Money::ofMinor((int) $row['price_amount'], $row['price_currency']);
            $compareAt = null !== $row['compare_at_amount'] && (int) $row['compare_at_amount'] > $amount->amount()
                ? Money::ofMinor((int) $row['compare_at_amount'], $row['price_currency'])
                : null;
            $prices[Uuid::fromBinary($row['variant_id'])->toRfc4122()] = ['amount' => $amount, 'compareAt' => $compareAt];
        }

        return $prices;
    }
}
