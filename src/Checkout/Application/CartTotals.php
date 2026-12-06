<?php

declare(strict_types=1);

namespace App\Checkout\Application;

use App\Shared\Domain\Money;
use App\Shipping\Application\ShippingOption;

/**
 * Fully priced cart: the single source for cart page, checkout and order placement.
 */
final readonly class CartTotals
{
    /**
     * @param list<CartLine>                            $lines
     * @param array<int, Money>                         $taxes           tax amount per rate (basis points)
     * @param array<int, Money>                         $grossPerRate    taxable gross amount per rate incl. shipping share
     * @param list<ShippingOption>                      $shippingOptions
     * @param list<string>                              $errors          translation keys that block ordering
     * @param list<Money>                               $lineDiscounts   discount per line (promotions + coupon), same order as $lines
     * @param list<array{label: string, amount: Money}> $promotions      automatic promotions applied
     */
    public function __construct(
        public array $lines,
        public Money $subtotal,
        public Money $discount,
        public ?string $couponCode,
        public ?string $couponError,
        public bool $freeShippingCoupon,
        public ?ShippingOption $shipping,
        public array $shippingOptions,
        public Money $total,
        public array $taxes,
        public array $grossPerRate,
        public Money $net,
        public int $weightGrams,
        public bool $requiresShipping,
        public ?Money $minimumOrderValue,
        public array $errors,
        public array $lineDiscounts = [],
        public array $promotions = [],
        public ?Money $couponDiscount = null,
    ) {
    }

    public function isEmpty(): bool
    {
        return [] === $this->lines;
    }

    public function isOrderable(): bool
    {
        return !$this->isEmpty() && [] === $this->errors;
    }

    public function itemCount(): int
    {
        return array_sum(array_map(static fn (CartLine $l): int => $l->quantity, $this->lines));
    }

    public function taxTotal(): Money
    {
        return Money::sum(array_values($this->taxes), $this->total->currency());
    }
}
