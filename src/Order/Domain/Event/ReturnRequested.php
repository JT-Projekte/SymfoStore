<?php

declare(strict_types=1);

namespace App\Order\Domain\Event;

final class ReturnRequested extends OrderEvent
{
    public function __construct(string $orderId, string $orderNumber, public readonly string $returnId)
    {
        parent::__construct($orderId, $orderNumber);
    }
}
