<?php

declare(strict_types=1);

namespace App\Catalog\Application;

use App\Catalog\Domain\Product;
use App\Settings\Application\ShopSettingsProvider;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Attribute\AsTwigFunction;

/**
 * Delivery time shown on the product page (product value or shop default).
 */
final readonly class DeliveryTime
{
    public function __construct(
        private ShopSettingsProvider $settings,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @return array{min: int, max: int}|null null for goods that are not shipped
     */
    public function daysFor(Product $product): ?array
    {
        if (!$product->getType()->requiresShipping()) {
            return null;
        }
        $settings = $this->settings->get();
        $min = $product->getDeliveryDaysMin() ?? $settings->deliveryDaysMin;
        $max = max($min, $product->getDeliveryDaysMax() ?? ($product->getDeliveryDaysMin() ?? $settings->deliveryDaysMax));

        return ['min' => $min, 'max' => $max];
    }

    #[AsTwigFunction('delivery_time')]
    public function label(Product $product, bool $inStock = true): string
    {
        if (!$product->getType()->requiresShipping()) {
            return $this->translator->trans('delivery.instant');
        }
        if (!$inStock) {
            return $this->translator->trans('delivery.out_of_stock');
        }
        $days = $this->daysFor($product);
        \assert(null !== $days);

        return $this->translator->trans('delivery.days', ['min' => $days['min'], 'max' => $days['max']]);
    }
}
