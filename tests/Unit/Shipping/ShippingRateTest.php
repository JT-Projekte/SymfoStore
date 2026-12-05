<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shipping;

use App\Shared\Domain\Money;
use App\Shipping\Domain\Carrier;
use App\Shipping\Domain\RateBasis;
use App\Shipping\Domain\ShippingMethod;
use App\Shipping\Domain\ShippingRate;
use App\Shipping\Domain\ShippingZone;
use PHPUnit\Framework\TestCase;

final class ShippingRateTest extends TestCase
{
    public function testTiersMatchWeightOrOrderValue(): void
    {
        $zone = new ShippingZone('DE', ['de']);
        self::assertTrue($zone->covers('DE'));
        self::assertFalse($zone->covers('AT'));

        $light = new ShippingRate($zone, 490, 2000, RateBasis::Weight);
        self::assertTrue($light->matches(2000, Money::ofMinor(100, 'EUR')));
        self::assertFalse($light->matches(2001, Money::ofMinor(100, 'EUR')));

        $value = new ShippingRate($zone, 0, 5000, RateBasis::OrderValue);
        self::assertTrue($value->matches(99_999, Money::ofMinor(5000, 'EUR')));
        self::assertFalse($value->matches(1, Money::ofMinor(5001, 'EUR')));

        self::assertTrue((new ShippingRate($zone, 990))->matches(1_000_000, Money::ofMinor(1, 'EUR')), 'no upper limit');
        self::assertNull((new ShippingRate())->getZone());
    }

    public function testTrackingUrls(): void
    {
        $method = new ShippingMethod('dhl');
        $method->setCarrier(Carrier::Dhl);
        self::assertStringEndsWith('piececode=00340434', (string) $method->trackingUrl('00340434'));

        $method->setTrackingUrlTemplate('https://track.example/{tracking}');
        self::assertSame('https://track.example/A%20B', $method->trackingUrl('A B'));
    }
}
