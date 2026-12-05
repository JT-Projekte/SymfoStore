<?php

declare(strict_types=1);

namespace App\Pricing\Application;

use App\Pricing\Domain\TaxClass;
use App\Settings\Application\ShopSettingsProvider;

/**
 * Resolves the VAT rate for a tax class. Prices are entered gross for the shop's country;
 * cross-border rates (EU OSS) are out of scope for v1. Small businesses (§ 19 UStG) charge no VAT.
 */
final readonly class TaxResolver
{
    public function __construct(private ShopSettingsProvider $settings)
    {
    }

    public function rateFor(TaxClass $taxClass): int
    {
        $settings = $this->settings->get();
        if ($settings->smallBusiness) {
            return 0;
        }

        return $taxClass->rateFor($settings->countryCode) ?? 0;
    }
}
