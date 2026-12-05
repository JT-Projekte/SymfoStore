<?php

declare(strict_types=1);

namespace App\Order\Domain;

/**
 * Places of the "order" state machine (config/packages/workflow.yaml).
 */
enum OrderState: string
{
    case New = 'new';
    case Paid = 'paid';
    case Processing = 'processing';
    case Shipped = 'shipped';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Returned = 'returned';

    public function label(): string
    {
        return 'order.state.'.$this->value;
    }
}
