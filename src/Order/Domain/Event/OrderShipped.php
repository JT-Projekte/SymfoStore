<?php

declare(strict_types=1);

namespace App\Order\Domain\Event;

/**
 * Goods of the order were shipped (the whole order or its last open part).
 */
final class OrderShipped extends OrderEvent
{
    public function __construct(string $orderId, string $orderNumber, public readonly ?string $shipmentId = null)
    {
        parent::__construct($orderId, $orderNumber);
    }
}
