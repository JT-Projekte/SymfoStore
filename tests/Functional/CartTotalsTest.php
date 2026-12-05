<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Cart\Domain\Cart;
use App\Checkout\Application\CartTotalsCalculator;
use App\Settings\Application\ShopSettingsProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Pricing of mixed tax rates, coupons and shipping against the demo catalog.
 */
final class CartTotalsTest extends KernelTestCase
{
    use ShopTestTrait;

    private function cart(): Cart
    {
        $cart = new Cart('test-token-'.bin2hex(random_bytes(8)), 'de', new \DateTimeImmutable());
        $this->em()->persist($cart);

        return $cart;
    }

    public function testMixedTaxRatesSplitShippingProportionally(): void
    {
        $cart = $this->cart();
        $now = new \DateTimeImmutable();
        $cart->add($this->variant('MUG-CLASSIC'), 1, $now);        // 18,90 € at 19 %
        $cart->add($this->variant('COF-ESPRESSO-250G'), 1, $now);  //  8,90 € at 7 %

        $totals = self::getContainer()->get(CartTotalsCalculator::class)->calculate($cart);

        self::assertSame(2780, $totals->subtotal->amount());
        self::assertSame('dhl', $totals->shipping?->code);
        self::assertSame(490, $totals->shipping->price->amount());
        self::assertSame(3270, $totals->total->amount());
        // Shipping 4,90 € split 18,90 : 8,90 → 3,33 € (19 %) + 1,57 € (7 %)
        self::assertSame(2223, $totals->grossPerRate[1900]->amount());
        self::assertSame(1047, $totals->grossPerRate[700]->amount());
        self::assertSame(355, $totals->taxes[1900]->amount());
        self::assertSame(68, $totals->taxes[700]->amount());
        self::assertSame($totals->total->amount(), $totals->net->plus($totals->taxTotal())->amount());
        self::assertNotNull($totals->lines[1]->basePrice, 'coffee shows a base price');
        self::assertSame(3560, $totals->lines[1]->basePrice->price->amount());
    }

    public function testCouponAndFreeShippingThreshold(): void
    {
        $cart = $this->cart();
        $cart->add($this->variant('HO-CLASSIC-BLACK-M'), 1, new \DateTimeImmutable()); // 59,90 €
        $cart->applyCoupon('fuenf');

        $totals = self::getContainer()->get(CartTotalsCalculator::class)->calculate($cart);

        self::assertNull($totals->couponError);
        self::assertSame(500, $totals->discount->amount());
        self::assertTrue($totals->shipping?->free, '54,90 € after discount is still above 50 €');
        self::assertSame(5490, $totals->total->amount());
    }

    public function testDigitalOnlyCartNeedsNoShippingAndSmallBusinessHasNoTax(): void
    {
        $settings = self::getContainer()->get(ShopSettingsProvider::class)->getForUpdate();
        $settings->smallBusiness = true;

        $cart = $this->cart();
        $cart->add($this->variant('EB-SHOP'), 1, new \DateTimeImmutable());
        $totals = self::getContainer()->get(CartTotalsCalculator::class)->calculate($cart);

        self::assertFalse($totals->requiresShipping);
        self::assertSame('digital', $totals->shipping?->code);
        self::assertSame([], $totals->taxes);
        self::assertSame($totals->total->amount(), $totals->net->amount());
    }

    public function testMinimumOrderValueAndStockErrors(): void
    {
        $settings = self::getContainer()->get(ShopSettingsProvider::class)->getForUpdate();
        $settings->minimumOrderValue = 10_000;

        $cart = $this->cart();
        $cart->add($this->variant('SOCK-WOOL'), 1, new \DateTimeImmutable()); // sold out in the demo data
        $totals = self::getContainer()->get(CartTotalsCalculator::class)->calculate($cart);

        self::assertFalse($totals->isOrderable());
        self::assertContains('cart.error.minimum_order_value', $totals->errors);
        self::assertContains('cart.error.insufficient_stock', $totals->errors);
    }
}
