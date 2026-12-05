<?php

declare(strict_types=1);

namespace App\Pricing\Application;

use App\Catalog\Domain\ProductVariant;
use App\Pricing\Domain\Price;
use App\Shared\Domain\Money;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Write side of the Pricing module. The caller flushes.
 */
final readonly class PriceManager
{
    public function __construct(
        private EntityManagerInterface $em,
        private PriceQuery $prices,
    ) {
    }

    public function setDefaultPrice(ProductVariant $variant, Money $gross, ?Money $compareAt = null): Price
    {
        $price = $this->prices->defaultPriceFor($variant);
        if (!$price instanceof Price) {
            $price = new Price($variant, $gross);
            $this->em->persist($price);
        } else {
            $price->changeAmount($gross);
        }
        $price->setCompareAtAmount($compareAt);

        return $price;
    }
}
