<?php

declare(strict_types=1);

namespace App\Order\Domain\Event;

/**
 * Order was cancelled (stock released, refund if paid).
 */
final class OrderCancelled extends OrderEvent
{
}
