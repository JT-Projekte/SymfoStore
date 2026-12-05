<?php

declare(strict_types=1);

namespace App\Tests\Unit\Pricing;

use App\Catalog\Domain\BaseUnit;
use App\Pricing\Application\BasePrice;
use App\Pricing\Domain\Coupon;
use App\Pricing\Domain\CouponType;
use App\Shared\Domain\Money;
use PHPUnit\Framework\TestCase;

final class CouponAndBasePriceTest extends TestCase
{
    public function testPercentAndFixedDiscounts(): void
    {
        $subtotal = Money::ofMinor(4990, 'EUR');

        self::assertSame(499, (new Coupon('ten', CouponType::Percent, 1000))->discountFor($subtotal)->amount());
        self::assertSame(500, (new Coupon('five', CouponType::Fixed, 500))->discountFor($subtotal)->amount());
        self::assertSame(4990, (new Coupon('big', CouponType::Fixed, 10000))->discountFor($subtotal)->amount(), 'never more than the subtotal');
        $free = new Coupon('free', CouponType::FreeShipping, 0);
        self::assertTrue($free->grantsFreeShipping());
        self::assertTrue($free->discountFor($subtotal)->isZero());
        self::assertSame('TEN', (new Coupon(' ten '))->getCode());
    }

    public function testRejectionReasons(): void
    {
        $now = new \DateTimeImmutable('2026-12-05 12:00');
        $coupon = new Coupon('SALE', CouponType::Percent, 1000);
        $subtotal = Money::ofMinor(2000, 'EUR');
        self::assertNull($coupon->rejectionReason($subtotal, $now));

        $coupon->setMinOrderValue(3000);
        self::assertSame('coupon.min_order_value', $coupon->rejectionReason($subtotal, $now));
        $coupon->setMinOrderValue(null);

        $coupon->setValidUntil(new \DateTimeImmutable('2026-12-01'));
        self::assertSame('coupon.expired', $coupon->rejectionReason($subtotal, $now));
        $coupon->setValidUntil(null);

        $coupon->setValidFrom(new \DateTimeImmutable('2026-12-24'));
        self::assertSame('coupon.not_yet_valid', $coupon->rejectionReason($subtotal, $now));
        $coupon->setValidFrom(null);

        $coupon->setUsageLimit(1);
        $coupon->registerUsage();
        self::assertSame('coupon.exhausted', $coupon->rejectionReason($subtotal, $now));

        $coupon->setActive(false);
        self::assertSame('coupon.invalid', $coupon->rejectionReason($subtotal, $now));
    }

    public function testBasePricePerKilogramAndLitre(): void
    {
        $coffee = BasePrice::calculate(Money::ofMinor(890, 'EUR'), BaseUnit::Kilogram, 250);
        self::assertSame(3560, $coffee->price->amount());
        self::assertSame('0,25', $coffee->contentLabel());

        $oil = BasePrice::calculate(Money::ofMinor(1490, 'EUR'), BaseUnit::Litre, 500);
        self::assertSame(2980, $oil->price->amount());

        $bag = BasePrice::calculate(Money::ofMinor(2890, 'EUR'), BaseUnit::Kilogram, 1000);
        self::assertSame('1', $bag->contentLabel());
        self::assertSame(2890, $bag->price->amount());
    }
}
