<?php

declare(strict_types=1);

namespace App\Tests\Unit\Inventory;

use App\Catalog\Domain\Product;
use App\Catalog\Domain\ProductType;
use App\Catalog\Domain\ProductVariant;
use App\Inventory\Domain\Event\StockLow;
use App\Inventory\Domain\InsufficientStock;
use App\Inventory\Domain\StockItem;
use App\Pricing\Domain\TaxClass;
use PHPUnit\Framework\TestCase;

final class StockItemTest extends TestCase
{
    private function variant(): ProductVariant
    {
        return new ProductVariant(new Product(ProductType::Physical, new TaxClass('standard', 'Standard')), 'SKU-1');
    }

    public function testReserveAndCommit(): void
    {
        $item = new StockItem($this->variant(), 10);
        $item->reserve(3);

        self::assertSame(7, $item->getAvailable());
        self::assertSame(3, $item->getReserved());

        $item->commitReservation(3);
        self::assertSame(7, $item->getOnHand());
        self::assertSame(0, $item->getReserved());
        self::assertSame(7, $item->getAvailable());
    }

    public function testReleaseReservation(): void
    {
        $item = new StockItem($this->variant(), 5);
        $item->reserve(5);
        $item->releaseReservation(5);

        self::assertSame(5, $item->getAvailable());
    }

    public function testCannotOversell(): void
    {
        $item = new StockItem($this->variant(), 2);

        $this->expectException(InsufficientStock::class);
        $item->reserve(3);
    }

    public function testUntrackedItemsAreAlwaysAvailable(): void
    {
        $item = new StockItem($this->variant(), 0, false);
        $item->reserve(100);

        self::assertTrue($item->isInStock(1000));
        self::assertSame(0, $item->getReserved());
    }

    public function testRecordsLowStockEvent(): void
    {
        $item = new StockItem($this->variant(), 5);
        $item->releaseEvents();
        $item->reserve(3);

        $events = $item->releaseEvents();
        self::assertCount(1, $events);
        self::assertInstanceOf(StockLow::class, $events[0]);
        self::assertSame(2, $events[0]->available);
    }
}
