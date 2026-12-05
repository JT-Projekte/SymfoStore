<?php

declare(strict_types=1);

namespace App\Order\Domain\Event;

final class CreditNoteIssued extends OrderEvent
{
    public function __construct(string $orderId, string $orderNumber, public readonly string $creditNoteId)
    {
        parent::__construct($orderId, $orderNumber);
    }
}
