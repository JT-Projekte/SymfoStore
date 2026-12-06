<?php

declare(strict_types=1);

namespace App\Order\Application\Message;

use App\Shared\Application\Message\AsyncMessage;

/**
 * Renders and sends a transactional order mail (with PDF attachments) in the worker.
 */
final readonly class SendOrderMail implements AsyncMessage
{
    public const string CONFIRMATION = 'confirmation';
    public const string PAYMENT_RECEIVED = 'payment_received';
    public const string SHIPPED = 'shipped';
    public const string CANCELLED = 'cancelled';
    public const string REFUNDED = 'refunded';
    public const string WITHDRAWAL = 'withdrawal';

    public function __construct(
        public string $orderId,
        public string $type,
        public ?string $documentId = null,
    ) {
    }
}
