<?php

declare(strict_types=1);

namespace App\Shipping\Application;

use App\Shared\Domain\Money;

/**
 * What the calculator needs to know about a cart.
 */
final readonly class ShippingContext
{
    public function __construct(
        public string $countryCode,
        public int $weightGrams,
        public Money $orderValue,
        public bool $requiresShipping = true,
        public bool $packstation = false,
    ) {
    }
}
