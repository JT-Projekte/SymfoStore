<?php

declare(strict_types=1);

namespace App\Order\Domain\Event;

final class OrderPartiallyShipped extends OrderEvent
{
    public function __construct(string $orderId, string $orderNumber, public readonly string $shipmentId)
    {
        parent::__construct($orderId, $orderNumber);
    }
}
