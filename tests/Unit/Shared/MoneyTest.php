<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared;

use App\Shared\Domain\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function testCreatesFromDecimalAndMinorUnits(): void
    {
        self::assertSame(1999, Money::of('19.99', 'EUR')->amount());
        self::assertSame(1999, Money::ofMinor(1999, 'eur')->amount());
        self::assertSame('EUR', Money::ofMinor(1999, 'eur')->currency());
        self::assertSame('19.99', Money::ofMinor(1999, 'EUR')->toDecimal());
        self::assertSame(2000, Money::of('19.995', 'EUR')->amount(), 'rounds half up');
    }

    public function testArithmetic(): void
    {
        $a = Money::ofMinor(1000, 'EUR');
        $b = Money::ofMinor(250, 'EUR');

        self::assertSame(1250, $a->plus($b)->amount());
        self::assertSame(750, $a->minus($b)->amount());
        self::assertSame(3000, $a->multipliedBy(3)->amount());
        self::assertSame(-1000, $a->negated()->amount());
        self::assertTrue($a->isGreaterThan($b));
        self::assertTrue($b->isLessThan($a));
        self::assertSame($b, $a->min($b));
        self::assertTrue(Money::zero('EUR')->isZero());
    }

    public function testRejectsCurrencyMismatch(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Money::ofMinor(100, 'EUR')->plus(Money::ofMinor(100, 'USD'));
    }

    /**
     * @return iterable<string, array{int, int, int, int}>
     */
    public static function grossNetProvider(): iterable
    {
        yield '19 % of 119.00' => [11900, 1900, 10000, 1900];
        yield '7 % of 10.70' => [1070, 700, 1000, 70];
        yield '19 % of 19.99' => [1999, 1900, 1680, 319];
        yield '0 %' => [500, 0, 500, 0];
    }

    #[DataProvider('grossNetProvider')]
    public function testGrossNetSplitNeverLosesACent(int $gross, int $rate, int $expectedNet, int $expectedTax): void
    {
        $money = Money::ofMinor($gross, 'EUR');

        self::assertSame($expectedNet, $money->grossToNet($rate)->amount());
        self::assertSame($expectedTax, $money->taxFromGross($rate)->amount());
        self::assertSame($gross, $money->grossToNet($rate)->plus($money->taxFromGross($rate))->amount());
    }

    public function testNetToGrossAndPercentage(): void
    {
        self::assertSame(11900, Money::ofMinor(10000, 'EUR')->netToGross(1900)->amount());
        self::assertSame(150, Money::ofMinor(1000, 'EUR')->percentage(1500)->amount());
        self::assertSame(333, Money::ofMinor(1000, 'EUR')->multipliedByRatio(1, 3)->amount());
    }

    public function testAllocateDistributesRemainder(): void
    {
        $parts = Money::ofMinor(1000, 'EUR')->allocate([1, 1, 1]);

        self::assertSame([334, 333, 333], array_map(static fn (Money $m): int => $m->amount(), $parts));
    }

    public function testFormatsForLocale(): void
    {
        self::assertSame("19,99\u{a0}€", Money::ofMinor(1999, 'EUR')->format('de_DE'));
        self::assertSame(['amount' => 1999, 'currency' => 'EUR', 'decimal' => '19.99'], Money::ofMinor(1999, 'EUR')->jsonSerialize());
    }
}
