<?php

declare(strict_types=1);

namespace App\Checkout\Application;

use App\Cart\Domain\Cart;
use App\Cart\Domain\CartItem;
use App\Catalog\Domain\Category;
use App\Catalog\Domain\ProductVariant;
use App\Inventory\Application\StockQuery;
use App\Pricing\Application\BasePrice;
use App\Pricing\Application\CouponService;
use App\Pricing\Application\PriceResolver;
use App\Pricing\Application\PromotionService;
use App\Pricing\Application\TaxResolver;
use App\Pricing\Domain\Coupon;
use App\Settings\Application\ShopSettingsProvider;
use App\Shared\Domain\Money;
use App\Shipping\Application\ShippingCalculator;
use App\Shipping\Application\ShippingContext;
use App\Shipping\Application\ShippingOption;
use Symfony\Component\Uid\Uuid;

/**
 * Prices a cart from scratch: current prices, tax rates, stock, coupon, shipping.
 *
 * Tax handling (gross prices): the coupon discount is allocated to the lines in proportion to
 * their gross totals, and shipping costs are taxed proportionally to the remaining goods value
 * per tax rate (German "Nebenleistung" rule). Tax per rate is derived from the gross amount
 * per rate, so net + tax always equals gross exactly.
 */
final readonly class CartTotalsCalculator
{
    public function __construct(
        private PriceResolver $prices,
        private StockQuery $stock,
        private TaxResolver $taxes,
        private CouponService $coupons,
        private PromotionService $promotions,
        private ShippingCalculator $shipping,
        private ShopSettingsProvider $settings,
    ) {
    }

    public function calculate(Cart $cart, ?string $countryCode = null): CartTotals
    {
        $settings = $this->settings->get();
        $currency = $settings->currency;
        $locale = $cart->getLocale();
        $countryCode ??= $cart->getDeliveryAddress()['countryCode'] ?? $settings->countryCode;

        $variants = array_map(static fn (CartItem $item): ProductVariant => $item->getVariant(), $cart->getItems()->toArray());
        $ids = array_values(array_map(static fn (ProductVariant $v): Uuid => $v->getId(), $variants));
        $quantities = [];
        foreach ($cart->getItems() as $item) {
            $key = $item->getVariant()->getId()->toRfc4122();
            $quantities[$key] = ($quantities[$key] ?? 0) + $item->getQuantity();
        }
        // Customer-group and tier prices (by the total quantity of the variant in the cart).
        $priceMap = $this->prices->resolve($ids, $cart->getCustomer()?->getGroup()?->getId(), $quantities);
        $stockMap = $this->stock->availableForVariants($ids);

        $lines = [];
        $errors = [];
        foreach ($cart->getItems() as $item) {
            $variant = $item->getVariant();
            $id = $variant->getId()->toRfc4122();
            $price = $priceMap[$id]['amount'] ?? null;
            if (null === $price || !$variant->isActive() || !$variant->getProduct()->isPurchasable()) {
                $errors[] = 'cart.error.item_unavailable';
                continue;
            }
            $available = \array_key_exists($id, $stockMap) ? $stockMap[$id] : 0;
            $basePrice = $variant->hasBasePrice() && null !== $variant->getBaseUnit() && null !== $variant->getContentMilli()
                ? BasePrice::calculate($price, $variant->getBaseUnit(), $variant->getContentMilli())
                : null;
            $line = new CartLine(
                $item->getId()->toRfc4122(),
                $variant,
                $variant->getProduct()->getName($locale),
                $variant->getOptionLabel($locale),
                $item->getQuantity(),
                $price,
                $price->multipliedBy($item->getQuantity()),
                $this->taxes->rateFor($variant->getProduct()->getTaxClass()),
                $available,
                $basePrice,
            );
            if (!$line->isAvailable()) {
                $errors[] = 'cart.error.insufficient_stock';
            }
            $lines[] = $line;
        }

        $subtotal = Money::sum(array_map(static fn (CartLine $l): Money => $l->total, $lines), $currency);

        // Automatic promotions, each allocated to its eligible lines only (correct tax per rate).
        $lineDiscounts = array_fill(0, \count($lines), Money::zero($currency));
        $promotions = [];
        foreach ([] === $lines ? [] : $this->promotions->applicable($cart->getCustomer()?->getGroup()?->getId()) as $applicable) {
            $eligible = [];
            foreach ($lines as $i => $line) {
                if (null === $applicable['categoryIds'] || $this->inCategories($line->variant, $applicable['categoryIds'])) {
                    $eligible[$i] = $line->total->minus($lineDiscounts[$i]);
                }
            }
            if ([] === $eligible) {
                continue;
            }
            $amount = $applicable['promotion']->discountFor(Money::sum(array_values($eligible), $currency), $subtotal);
            if (!$amount->isPositive()) {
                continue;
            }
            $parts = $amount->allocate(array_values(array_map(static fn (Money $m): int => max(1, $m->amount()), $eligible)));
            foreach (array_keys($eligible) as $k => $i) {
                $lineDiscounts[$i] = $lineDiscounts[$i]->plus($parts[$k]);
            }
            $promotions[] = ['label' => $applicable['promotion']->getLabel(), 'amount' => $amount];
        }
        $promotionDiscount = Money::sum(array_column($promotions, 'amount'), $currency);
        $afterPromotions = $subtotal->minus($promotionDiscount);

        // Coupon (on the value after promotions), allocated to all lines
        $couponDiscount = Money::zero($currency);
        $couponError = null;
        $freeShippingCoupon = false;
        if (null !== $cart->getCouponCode() && [] !== $lines) {
            $coupon = $this->coupons->find($cart->getCouponCode());
            $couponError = $coupon instanceof Coupon ? $this->coupons->rejectionReason($coupon, $afterPromotions, $cart->getEmail()) : 'coupon.invalid';
            if ($coupon instanceof Coupon && null === $couponError) {
                $couponDiscount = $coupon->discountFor($afterPromotions);
                $freeShippingCoupon = $coupon->grantsFreeShipping();
            }
        }
        $couponRatios = array_values(array_map(static fn (CartLine $l, Money $d): int => max(1, $l->total->minus($d)->amount()), $lines, $lineDiscounts));
        if ($couponDiscount->isPositive() && [] !== $couponRatios) {
            $parts = $couponDiscount->allocate($couponRatios);
            foreach ($parts as $i => $part) {
                $lineDiscounts[$i] = $lineDiscounts[$i]->plus($part);
            }
        }
        $discount = $promotionDiscount->plus($couponDiscount);
        $goods = $subtotal->minus($discount);

        // Shipping
        $requiresShipping = array_any($lines, static fn (CartLine $l): bool => $l->requiresShipping());
        $weight = array_sum(array_map(static fn (CartLine $l): int => $l->weightGrams(), $lines));
        $packstation = str_starts_with(mb_strtolower($cart->getDeliveryAddress()['street'] ?? ''), 'packstation');
        $options = [] === $lines ? [] : $this->shipping->availableOptions(new ShippingContext((string) $countryCode, $weight, $goods, $requiresShipping, $packstation), $locale);
        if ($freeShippingCoupon) {
            $options = array_map(static fn (ShippingOption $o): ShippingOption => new ShippingOption($o->code, $o->name, $o->description, Money::zero($currency), true, $o->freeShippingThreshold), $options);
        }
        $shipping = null;
        foreach ($options as $option) {
            if ($option->code === $cart->getShippingMethodCode()) {
                $shipping = $option;
            }
        }
        $shipping ??= $options[0] ?? null;
        if ([] !== $lines && null === $shipping) {
            $errors[] = 'checkout.error.no_shipping_method';
        }
        $shippingCost = null === $shipping ? Money::zero($currency) : $shipping->price;

        // Minimum order value (goods value after discount)
        $minimum = null === $settings->minimumOrderValue ? null : Money::ofMinor($settings->minimumOrderValue, $currency);
        if ($minimum instanceof Money && [] !== $lines && $goods->isLessThan($minimum)) {
            $errors[] = 'cart.error.minimum_order_value';
        }

        // Taxes per rate
        $grossPerRate = [];
        foreach ($lines as $i => $line) {
            $grossPerRate[$line->taxRate] = ($grossPerRate[$line->taxRate] ?? Money::zero($currency))->plus($line->total->minus($lineDiscounts[$i]));
        }
        if ($shippingCost->isPositive() && [] !== $grossPerRate) {
            $rates = array_keys($grossPerRate);
            $parts = $shippingCost->allocate(array_map(static fn (Money $m): int => max(1, $m->amount()), array_values($grossPerRate)));
            foreach ($rates as $i => $rate) {
                $grossPerRate[$rate] = $grossPerRate[$rate]->plus($parts[$i]);
            }
        }
        krsort($grossPerRate);
        $taxes = [];
        foreach ($grossPerRate as $rate => $gross) {
            if ($rate > 0) {
                $taxes[$rate] = $gross->taxFromGross($rate);
            }
        }

        $total = $goods->plus($shippingCost);
        $net = $total->minus(Money::sum(array_values($taxes), $currency));

        return new CartTotals(
            $lines,
            $subtotal,
            $discount,
            $cart->getCouponCode(),
            $couponError,
            $freeShippingCoupon,
            $shipping,
            $options,
            $total,
            $taxes,
            $grossPerRate,
            $net,
            $weight,
            $requiresShipping,
            $minimum,
            array_values(array_unique($errors)),
            array_values($lineDiscounts),
            $promotions,
            $couponDiscount,
        );
    }

    /**
     * @param list<string> $categoryIds RFC 4122 ids
     */
    private function inCategories(ProductVariant $variant, array $categoryIds): bool
    {
        $product = $variant->getProduct();
        $ids = array_map(static fn (Category $c): string => $c->getId()->toRfc4122(), $product->getCategories()->toArray());
        if ($product->getMainCategory() instanceof Category) {
            $ids[] = $product->getMainCategory()->getId()->toRfc4122();
        }

        return [] !== array_intersect($ids, $categoryIds);
    }
}
