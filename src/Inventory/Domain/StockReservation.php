<?php

declare(strict_types=1);

namespace App\Inventory\Domain;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Stock reserved for an order between placement and shipment (or cancellation).
 */
#[ORM\Entity]
#[ORM\Table(name: 'stock_reservation')]
#[ORM\Index(name: 'idx_stock_reservation_order', columns: ['order_id'])]
class StockReservation
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(type: 'integer')]
    private int $quantity;

    #[ORM\Column(type: 'integer')]
    private int $committed = 0;

    #[ORM\Column(type: 'integer')]
    private int $released = 0;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: StockItem::class)]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private StockItem $stockItem,
        /** Order id (no foreign key – modules stay decoupled). */
        #[ORM\Column(type: 'uuid')]
        private Uuid $orderId,
        int $quantity,
        #[ORM\Column(type: 'datetime_immutable')]
        private \DateTimeImmutable $createdAt,
    ) {
        $this->id = Uuid::v7();
        $this->quantity = $quantity;
    }

    public function getStockItem(): StockItem
    {
        return $this->stockItem;
    }

    public function getOrderId(): Uuid
    {
        return $this->orderId;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function getOpenQuantity(): int
    {
        return $this->quantity - $this->committed - $this->released;
    }

    public function commit(int $quantity): int
    {
        $quantity = min($quantity, $this->getOpenQuantity());
        if ($quantity > 0) {
            $this->stockItem->commitReservation($quantity);
            $this->committed += $quantity;
        }

        return $quantity;
    }

    public function release(): int
    {
        $open = $this->getOpenQuantity();
        if ($open > 0) {
            $this->stockItem->releaseReservation($open);
            $this->released += $open;
        }

        return $open;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
