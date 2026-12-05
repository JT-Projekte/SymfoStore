<?php

declare(strict_types=1);

namespace App\Shipping\Domain;

/**
 * What a rate tier's upper bound refers to.
 */
enum RateBasis: string
{
    case Weight = 'weight';
    case OrderValue = 'order_value';
}
