<?php

declare(strict_types=1);

namespace App\Order\Application\Message;

/**
 * Dispatched hourly by the scheduler (transport "scheduler_shop").
 */
final readonly class CancelUnpaidOrdersMessage
{
}
