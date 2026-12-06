<?php

declare(strict_types=1);

namespace App\Integration\Application\Message;

use App\Shared\Application\Message\AsyncMessage;

final readonly class DispatchWebhooks implements AsyncMessage
{
    public function __construct(
        public string $event,
        public string $orderId,
        public string $occurredAt,
    ) {
    }
}
