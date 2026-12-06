<?php

declare(strict_types=1);

namespace App\Integration\Application\Message;

use App\Shared\Application\Message\AsyncMessage;

/**
 * One delivery to one endpoint – retried independently by Messenger.
 */
final readonly class DeliverWebhook implements AsyncMessage
{
    public function __construct(
        public string $endpointId,
        public string $deliveryId,
        public string $event,
        public string $body,
    ) {
    }
}
