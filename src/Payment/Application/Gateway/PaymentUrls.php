<?php

declare(strict_types=1);

namespace App\Payment\Application\Gateway;

final readonly class PaymentUrls
{
    public function __construct(
        public string $returnUrl,
        public string $cancelUrl,
        public string $webhookUrl,
    ) {
    }
}
