<?php

declare(strict_types=1);

namespace App\Order\Domain;

/**
 * Places of the "payment" state machine (on Payment) – mirrored on the order for listings.
 */
enum PaymentState: string
{
    case Open = 'open';
    case Authorized = 'authorized';
    case Paid = 'paid';
    case PartiallyRefunded = 'partially_refunded';
    case Refunded = 'refunded';
    case Failed = 'failed';

    public function label(): string
    {
        return 'payment.state.'.$this->value;
    }
}
