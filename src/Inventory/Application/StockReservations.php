<?php

declare(strict_types=1);

namespace App\Inventory\Application;

use App\Inventory\Domain\InsufficientStock;
use App\Inventory\Domain\StockItem;
use App\Inventory\Domain\StockReservation;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Public API of the Inventory module for order fulfilment. Must be called inside the
 * order placement / shipment transaction: stock rows are locked to prevent overselling.
 */
final readonly class StockReservations
{
    public function __construct(
        private EntityManagerInterface $em,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @param array<string, int> $quantities variant id (RFC 4122) => quantity
     *
     * @throws InsufficientStock
     */
    public function reserve(Uuid $orderId, array $quantities): void
    {
        ksort($quantities); // stable lock order prevents deadlocks
        foreach ($quantities as $variantId => $quantity) {
            $item = $this->lockedStockItem(Uuid::fromString($variantId));
            if (!$item instanceof StockItem) {
                throw new InsufficientStock($variantId, $quantity, 0);
            }
            $item->reserve($quantity);
            if ($item->isTracked()) {
                $this->em->persist(new StockReservation($item, $orderId, $quantity, $this->clock->now()));
            }
        }
    }

    public function releaseOrder(Uuid $orderId): int
    {
        $released = 0;
        foreach ($this->reservationsOf($orderId) as $reservation) {
            $released += $reservation->release();
        }

        return $released;
    }

    /**
     * Turns the reservation into a stock movement when goods leave the warehouse.
     */
    public function commit(Uuid $orderId, Uuid $variantId, int $quantity): void
    {
        foreach ($this->reservationsOf($orderId) as $reservation) {
            if ($quantity <= 0) {
                return;
            }
            if ($reservation->getStockItem()->getVariant()->getId()->equals($variantId)) {
                $quantity -= $reservation->commit($quantity);
            }
        }
    }

    /**
     * Puts returned goods back into stock.
     */
    public function restock(Uuid $variantId, int $quantity): void
    {
        $item = $this->lockedStockItem($variantId);
        if ($item instanceof StockItem && $item->isTracked() && $quantity > 0) {
            $item->restock($quantity);
        }
    }

    /**
     * @return list<StockReservation>
     */
    private function reservationsOf(Uuid $orderId): array
    {
        return $this->em->getRepository(StockReservation::class)->findBy(['orderId' => $orderId]);
    }

    private function lockedStockItem(Uuid $variantId): ?StockItem
    {
        $item = $this->em->createQueryBuilder()
            ->select('s')
            ->from(StockItem::class, 's')
            ->where('s.variant = :variant')
            ->setParameter('variant', $variantId, 'uuid')
            ->getQuery()
            ->setLockMode(LockMode::PESSIMISTIC_WRITE)
            ->getOneOrNullResult();

        return $item instanceof StockItem ? $item : null;
    }
}
