<?php

declare(strict_types=1);

namespace App\Shipping\Application;

use App\Shared\Domain\Money;

final readonly class ShippingOption
{
    public function __construct(
        public string $code,
        public string $name,
        public ?string $description,
        public Money $price,
        public bool $free,
        public ?Money $freeShippingThreshold,
    ) {
    }
}
