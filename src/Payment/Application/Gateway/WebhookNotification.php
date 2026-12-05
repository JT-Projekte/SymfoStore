<?php

declare(strict_types=1);

namespace App\Payment\Application\Gateway;

/**
 * Verified, provider-independent payment notification.
 */
final readonly class WebhookNotification
{
    public const string CAPTURED = 'captured';
    public const string FAILED = 'failed';
    public const string IGNORED = 'ignored';

    public function __construct(
        public string $eventId,
        public string $type,
        public string $kind,
        public ?string $paymentId,
        public ?string $externalId,
        public ?string $captureId,
        public string $payload,
    ) {
    }
}
