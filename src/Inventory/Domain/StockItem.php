<?php

declare(strict_types=1);

namespace App\Inventory\Domain;

use App\Catalog\Domain\ProductVariant;
use App\Inventory\Domain\Event\StockLow;
use App\Shared\Domain\Event\RecordsDomainEvents;
use App\Shared\Domain\Event\RecordsDomainEventsTrait;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Stock of one variant. available = onHand - reserved.
 * Untracked items (digital goods, services) are always available.
 */
#[ORM\Entity]
#[ORM\Table(name: 'stock_item')]
class StockItem implements RecordsDomainEvents
{
    use RecordsDomainEventsTrait;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(type: 'integer')]
    private int $onHand;

    #[ORM\Column(type: 'integer')]
    private int $reserved = 0;

    #[ORM\Column(type: 'integer')]
    private int $lowStockThreshold = 3;

    #[ORM\Version]
    #[ORM\Column(type: 'integer')]
    private int $version = 1;

    public function __construct(
        #[ORM\OneToOne(targetEntity: ProductVariant::class)]
        #[ORM\JoinColumn(unique: true, nullable: false, onDelete: 'CASCADE')]
        private ProductVariant $variant,
        int $onHand = 0,
        #[ORM\Column]
        private bool $tracked = true,
    ) {
        $this->id = Uuid::v7();
        $this->onHand = max(0, $onHand);
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getVariant(): ProductVariant
    {
        return $this->variant;
    }

    public function getOnHand(): int
    {
        return $this->onHand;
    }

    public function getReserved(): int
    {
        return $this->reserved;
    }

    public function getAvailable(): int
    {
        return $this->tracked ? max(0, $this->onHand - $this->reserved) : \PHP_INT_MAX;
    }

    public function isTracked(): bool
    {
        return $this->tracked;
    }

    public function setTracked(bool $tracked): void
    {
        $this->tracked = $tracked;
    }

    public function getLowStockThreshold(): int
    {
        return $this->lowStockThreshold;
    }

    public function setLowStockThreshold(int $lowStockThreshold): void
    {
        $this->lowStockThreshold = max(0, $lowStockThreshold);
    }

    public function isInStock(int $quantity = 1): bool
    {
        return !$this->tracked || $this->getAvailable() >= $quantity;
    }

    /**
     * Manual stock correction (admin, import).
     */
    public function setOnHand(int $onHand): void
    {
        $this->onHand = max(0, $onHand);
        $this->checkLowStock();
    }

    public function reserve(int $quantity): void
    {
        $this->assertPositive($quantity);
        if (!$this->isInStock($quantity)) {
            throw new InsufficientStock($this->variant->getSku(), $quantity, $this->getAvailable());
        }
        if ($this->tracked) {
            $this->reserved += $quantity;
            $this->checkLowStock();
        }
    }

    public function releaseReservation(int $quantity): void
    {
        $this->assertPositive($quantity);
        if ($this->tracked) {
            $this->reserved = max(0, $this->reserved - $quantity);
        }
    }

    /**
     * Turns a reservation into an actual stock movement (goods shipped).
     */
    public function commitReservation(int $quantity): void
    {
        $this->assertPositive($quantity);
        if ($this->tracked) {
            $this->reserved = max(0, $this->reserved - $quantity);
            $this->onHand = max(0, $this->onHand - $quantity);
        }
    }

    public function restock(int $quantity): void
    {
        $this->assertPositive($quantity);
        $this->onHand += $quantity;
    }

    private function checkLowStock(): void
    {
        if ($this->tracked && $this->getAvailable() <= $this->lowStockThreshold) {
            $this->recordEvent(new StockLow($this->variant->getId()->toRfc4122(), $this->variant->getSku(), $this->getAvailable()));
        }
    }

    private function assertPositive(int $quantity): void
    {
        if ($quantity < 1) {
            throw new \InvalidArgumentException('Quantity must be positive.');
        }
    }
}
