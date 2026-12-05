<?php

declare(strict_types=1);

namespace App\Order\Domain\Event;

use App\Shared\Domain\Event\AbstractDomainEvent;

/**
 * Base class of order events. Listeners load the order by id.
 */
abstract class OrderEvent extends AbstractDomainEvent
{
    public function __construct(
        public readonly string $orderId,
        public readonly string $orderNumber,
    ) {
        parent::__construct();
    }
}
