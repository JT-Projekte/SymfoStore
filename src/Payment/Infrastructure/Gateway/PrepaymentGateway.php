<?php

declare(strict_types=1);

namespace App\Payment\Infrastructure\Gateway;

use App\Payment\Application\Gateway\InvalidWebhook;
use App\Payment\Application\Gateway\PaymentGatewayInterface;
use App\Payment\Application\Gateway\PaymentUrls;
use App\Payment\Application\Gateway\WebhookNotification;
use App\Payment\Domain\Payment;
use App\Shared\Domain\Money;
use Symfony\Component\HttpFoundation\Request;

/**
 * Prepayment (bank transfer). The customer sees the bank details on the thank-you page and
 * in the confirmation mail; the merchant confirms the receipt in the admin. Refunds are
 * transferred manually and only recorded.
 */
final class PrepaymentGateway implements PaymentGatewayInterface
{
    public static function code(): string
    {
        return 'prepayment';
    }

    public function isAvailable(): bool
    {
        return true;
    }

    public function start(Payment $payment, PaymentUrls $urls): ?string
    {
        return null;
    }

    public function handleReturn(Payment $payment, Request $request): void
    {
    }

    public function parseWebhook(Request $request): WebhookNotification
    {
        throw new InvalidWebhook('Prepayment has no webhooks.');
    }

    public function supportsRefunds(): bool
    {
        return false;
    }

    public function refund(Payment $payment, Money $amount): string
    {
        return 'manual';
    }
}
