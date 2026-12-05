<?php

declare(strict_types=1);

namespace App\Checkout\Application;

use App\Catalog\Domain\ProductVariant;
use App\Pricing\Application\BasePrice;
use App\Shared\Domain\Money;

/**
 * A priced cart position (read model).
 */
final readonly class CartLine
{
    public function __construct(
        public string $itemId,
        public ProductVariant $variant,
        public string $name,
        public string $variantLabel,
        public int $quantity,
        public Money $unitPrice,
        public Money $total,
        public int $taxRate,
        public ?int $available,
        public ?BasePrice $basePrice,
    ) {
    }

    public function isAvailable(): bool
    {
        return null === $this->available || $this->available >= $this->quantity;
    }

    public function requiresShipping(): bool
    {
        return $this->variant->getProduct()->getType()->requiresShipping();
    }

    public function weightGrams(): int
    {
        return ($this->variant->getWeightGrams() ?? 0) * $this->quantity;
    }
}
