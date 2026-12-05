<?php

declare(strict_types=1);

namespace App\Tests\Unit\Order;

use App\Order\Domain\AddressSnapshot;
use App\Order\Domain\NumberSequence;
use App\Order\Domain\Order;
use App\Order\Domain\OrderItem;
use App\Shared\Domain\Money;
use PHPUnit\Framework\TestCase;

final class OrderDomainTest extends TestCase
{
    private function order(): Order
    {
        $address = new AddressSnapshot('Max', 'Muster', 'Weg 1', '10115', 'Berlin', 'DE');

        return new Order('10001', 'EUR', 'de', 'Max@Example.com', null, $address, $address, 'dhl', 'DHL', 'prepayment', 'Vorkasse', ['terms:de:1'], false, new \DateTimeImmutable());
    }

    public function testNumberSequencesAreGaplessAndFormatted(): void
    {
        $sequence = new NumberSequence('invoice', 'RE-{Y}-', 7, 5);
        $now = new \DateTimeImmutable('2026-12-05');

        self::assertSame('RE-2026-00007', $sequence->draw($now));
        self::assertSame('RE-2026-00008', $sequence->draw($now));
        self::assertSame(9, $sequence->getNextValue());
    }

    public function testTotalsAndTaxBreakdown(): void
    {
        $order = $this->order();
        self::assertSame('max@example.com', $order->getEmail());
        $order->setTotals(
            Money::ofMinor(3780, 'EUR'),
            Money::zero('EUR'),
            null,
            Money::ofMinor(490, 'EUR'),
            Money::ofMinor(4270, 'EUR'),
            [1900 => Money::ofMinor(4270, 'EUR')],
            [1900 => Money::ofMinor(682, 'EUR')],
        );

        self::assertSame(682, $order->getTaxTotal()->amount());
        self::assertSame(3588, $order->getNetTotal()->amount());
        $breakdown = $order->getTaxBreakdown();
        self::assertSame(3588, $breakdown[1900]['net']->amount());
        self::assertSame(682, $breakdown[1900]['tax']->amount());
    }

    public function testRefundsCannotExceedTheTotal(): void
    {
        $order = $this->order();
        $order->setTotals(Money::ofMinor(1000, 'EUR'), Money::zero('EUR'), null, Money::zero('EUR'), Money::ofMinor(1000, 'EUR'), [], []);
        $order->addRefund(Money::ofMinor(400, 'EUR'));
        self::assertSame(600, $order->getRefundableAmount()->amount());

        $this->expectException(\DomainException::class);
        $order->addRefund(Money::ofMinor(700, 'EUR'));
    }

    public function testPartialShipment(): void
    {
        $order = $this->order();
        $shirt = new OrderItem($order, null, null, 'TS-1', 'Shirt', 'M', 'physical', 3, Money::ofMinor(1990, 'EUR'), 1900, 180);
        $ebook = new OrderItem($order, null, null, 'EB-1', 'E-Book', null, 'digital', 1, Money::ofMinor(990, 'EUR'), 700, null);
        $order->addItem($shirt);
        $order->addItem($ebook);

        self::assertTrue($order->requiresShipping());
        self::assertTrue($order->hasDigitalItems());
        self::assertSame(0, $ebook->getOpenQuantity(), 'digital items never need shipping');
        $shirt->ship(2);
        self::assertFalse($order->isFullyShipped());
        $shirt->ship(1);
        self::assertTrue($order->isFullyShipped());

        $this->expectException(\DomainException::class);
        $shirt->ship(1);
    }

    public function testAddressSnapshotLines(): void
    {
        $address = AddressSnapshot::fromArray(['firstName' => 'Anna', 'lastName' => 'Paket', 'street' => 'Packstation 123', 'addition' => '12345678', 'postalCode' => '20095', 'city' => 'Hamburg', 'countryCode' => 'at', 'company' => '']);

        self::assertSame('AT', $address->countryCode);
        self::assertNull($address->company);
        self::assertSame(['Anna Paket', 'Packstation 123', '12345678', '20095 Hamburg', 'Österreich'], $address->lines());
    }
}
