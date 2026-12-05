<?php

declare(strict_types=1);

namespace App\Tests\Unit\Pricing;

use App\Catalog\Domain\Product;
use App\Catalog\Domain\ProductType;
use App\Catalog\Domain\ProductVariant;
use App\Pricing\Domain\Price;
use App\Pricing\Domain\TaxClass;
use App\Pricing\Domain\TaxRate;
use App\Shared\Domain\Money;
use PHPUnit\Framework\TestCase;

final class TaxAndPriceTest extends TestCase
{
    public function testTaxRatePercentConversion(): void
    {
        $rate = new TaxRate('de', 1900);
        self::assertSame('DE', $rate->getCountryCode());
        self::assertSame('19', $rate->getRatePercent());

        $rate->setRatePercent('7,5');
        self::assertSame(750, $rate->getRateBasisPoints());
        self::assertSame('7.5', $rate->getRatePercent());
    }

    public function testInvalidRateIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new TaxRate())->setRatePercent('abc');
    }

    public function testTaxClassResolvesRateByCountry(): void
    {
        $class = new TaxClass('standard', 'Standard');
        $class->addRate(new TaxRate('DE', 1900));
        $class->addRate(new TaxRate('AT', 2000));

        self::assertSame(1900, $class->rateFor('de'));
        self::assertSame(2000, $class->rateFor('AT'));
        self::assertNull($class->rateFor('FR'));
    }

    public function testCompareAtPriceIsOnlyADiscountWhenHigher(): void
    {
        $variant = new ProductVariant(new Product(ProductType::Physical, new TaxClass('standard', 'Standard')), 'SKU');
        $price = new Price($variant, Money::ofMinor(1990, 'EUR'));
        self::assertTrue($price->isDefault());
        self::assertFalse($price->hasDiscount());

        $price->setCompareAtAmount(Money::ofMinor(2490, 'EUR'));
        self::assertTrue($price->hasDiscount());
        self::assertSame(2490, $price->getCompareAtAmount()?->amount());

        $price->setCompareAtAmount(Money::ofMinor(1000, 'EUR'));
        self::assertFalse($price->hasDiscount());
    }

    public function testNegativePricesAreRejected(): void
    {
        $variant = new ProductVariant(new Product(ProductType::Physical, new TaxClass('standard', 'Standard')), 'SKU');

        $this->expectException(\InvalidArgumentException::class);
        new Price($variant, Money::ofMinor(-1, 'EUR'));
    }
}
