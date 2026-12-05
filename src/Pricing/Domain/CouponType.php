<?php

declare(strict_types=1);

namespace App\Pricing\Domain;

enum CouponType: string
{
    /** value = basis points (10 % = 1000) */
    case Percent = 'percent';
    /** value = minor units (gross) */
    case Fixed = 'fixed';
    case FreeShipping = 'free_shipping';
}
