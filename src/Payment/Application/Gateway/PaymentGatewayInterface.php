<?php

declare(strict_types=1);

namespace App\Payment\Application\Gateway;

use App\Payment\Domain\Payment;
use App\Shared\Domain\Money;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpFoundation\Request;

/**
 * Adapter to a payment provider. Card data never touches the shop (PCI-DSS SAQ A):
 * adapters only use hosted payment pages / redirects.
 */
#[AutoconfigureTag('symfostore.payment_gateway')]
interface PaymentGatewayInterface
{
    /** Gateway code stored on payment methods, e.g. "stripe". */
    public static function code(): string;

    /** False when credentials are missing – the method is then hidden at checkout. */
    public function isAvailable(): bool;

    /**
     * Starts the payment. Returns the URL to redirect the customer to, or null when the
     * customer pays offline (prepayment).
     */
    public function start(Payment $payment, PaymentUrls $urls): ?string;

    /**
     * Called when the customer returns from the provider. Must not mark the payment as paid –
     * only the verified webhook does that – but may complete provider-side steps (e.g. PayPal capture).
     */
    public function handleReturn(Payment $payment, Request $request): void;

    /**
     * Verifies the signature and translates the provider notification.
     *
     * @throws InvalidWebhook
     */
    public function parseWebhook(Request $request): WebhookNotification;

    public function supportsRefunds(): bool;

    /**
     * Refunds via the provider and returns the provider's refund id.
     */
    public function refund(Payment $payment, Money $amount): string;
}
