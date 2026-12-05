<?php

declare(strict_types=1);

namespace App\Order\Domain;

/**
 * Places of the "order_shipping" state machine.
 */
enum ShippingState: string
{
    case Pending = 'pending';
    case PartiallyShipped = 'partially_shipped';
    case Shipped = 'shipped';
    case Delivered = 'delivered';

    public function label(): string
    {
        return 'shipping.state.'.$this->value;
    }
}
