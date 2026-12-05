<?php

declare(strict_types=1);

namespace App\Order\Domain\Event;

final class OrderRefunded extends OrderEvent
{
    public function __construct(string $orderId, string $orderNumber, public readonly int $amount, public readonly ?string $creditNoteId)
    {
        parent::__construct($orderId, $orderNumber);
    }
}
