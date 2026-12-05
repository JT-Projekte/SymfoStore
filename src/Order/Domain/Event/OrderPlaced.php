<?php

declare(strict_types=1);

namespace App\Order\Domain\Event;

/**
 * Order was placed (stock reserved, payment open).
 */
final class OrderPlaced extends OrderEvent
{
}
