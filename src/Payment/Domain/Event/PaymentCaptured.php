<?php

declare(strict_types=1);

namespace App\Payment\Domain\Event;

use App\Shared\Domain\Event\AbstractDomainEvent;

final class PaymentCaptured extends AbstractDomainEvent
{
    public function __construct(public readonly string $paymentId, public readonly string $orderId, public readonly int $amount)
    {
        parent::__construct();
    }
}
