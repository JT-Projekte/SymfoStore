<?php

declare(strict_types=1);

namespace App\Payment\Infrastructure\Gateway;

use App\Payment\Application\Gateway\InvalidWebhook;
use App\Payment\Application\Gateway\PaymentGatewayInterface;
use App\Payment\Application\Gateway\PaymentUrls;
use App\Payment\Application\Gateway\WebhookNotification;
use App\Payment\Domain\Payment;
use App\Shared\Domain\Money;
use Stripe\Exception\SignatureVerificationException;
use Stripe\StripeClient;
use Stripe\Webhook;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;

/**
 * Stripe Checkout (hosted). Card, SEPA Direct Debit, Klarna & co. are enabled in the
 * Stripe dashboard ("dynamic payment methods"). Requires STRIPE_SECRET_KEY and
 * STRIPE_WEBHOOK_SECRET; the webhook endpoint is /payment/webhook/stripe with the events
 * checkout.session.completed, checkout.session.async_payment_succeeded,
 * checkout.session.async_payment_failed and checkout.session.expired.
 */
final class StripeGateway implements PaymentGatewayInterface
{
    private ?StripeClient $client = null;

    public function __construct(
        #[Autowire('%env(default::STRIPE_SECRET_KEY)%')]
        private readonly ?string $secretKey,
        #[Autowire('%env(default::STRIPE_WEBHOOK_SECRET)%')]
        private readonly ?string $webhookSecret,
    ) {
    }

    public static function code(): string
    {
        return 'stripe';
    }

    public function isAvailable(): bool
    {
        return null !== $this->secretKey && 1 === preg_match('/^(sk|rk)_(test|live)_[A-Za-z0-9]{10,}$/', $this->secretKey)
            && null !== $this->webhookSecret && str_starts_with($this->webhookSecret, 'whsec_');
    }

    public function start(Payment $payment, PaymentUrls $urls): string
    {
        $order = $payment->getOrder();
        $session = $this->client()->checkout->sessions->create([
            'mode' => 'payment',
            'client_reference_id' => $payment->getId()->toRfc4122(),
            'customer_email' => $order->getEmail(),
            'locale' => 'en' === $order->getLocale() ? 'en' : 'de',
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => strtolower($payment->getAmount()->currency()),
                    'unit_amount' => $payment->getAmount()->amount(),
                    'product_data' => ['name' => 'Order '.$order->getNumber()],
                ],
            ]],
            'metadata' => ['payment_id' => $payment->getId()->toRfc4122(), 'order_number' => $order->getNumber()],
            'payment_intent_data' => ['metadata' => ['payment_id' => $payment->getId()->toRfc4122(), 'order_number' => $order->getNumber()]],
            'success_url' => $urls->returnUrl,
            'cancel_url' => $urls->cancelUrl,
        ], ['idempotency_key' => 'checkout_'.$payment->getId()->toRfc4122()]);

        $payment->setExternalId($session->id);

        return (string) $session->url;
    }

    public function handleReturn(Payment $payment, Request $request): void
    {
        // Nothing to do: Stripe confirms the payment via webhook.
    }

    public function parseWebhook(Request $request): WebhookNotification
    {
        $payload = $request->getContent();
        try {
            $event = Webhook::constructEvent($payload, (string) $request->headers->get('Stripe-Signature'), (string) $this->webhookSecret);
        } catch (SignatureVerificationException|\UnexpectedValueException $e) {
            throw new InvalidWebhook($e->getMessage(), 0, $e);
        }

        $object = $event->data->object;
        $paymentId = $object->metadata->payment_id ?? $object->client_reference_id ?? null;
        $kind = match ($event->type) {
            'checkout.session.completed' => 'paid' === ($object->payment_status ?? null) ? WebhookNotification::CAPTURED : WebhookNotification::IGNORED,
            'checkout.session.async_payment_succeeded' => WebhookNotification::CAPTURED,
            'checkout.session.async_payment_failed', 'checkout.session.expired' => WebhookNotification::FAILED,
            default => WebhookNotification::IGNORED,
        };

        return new WebhookNotification(
            $event->id,
            $event->type,
            $kind,
            \is_string($paymentId) ? $paymentId : null,
            \is_string($object->id ?? null) ? $object->id : null,
            \is_string($object->payment_intent ?? null) ? $object->payment_intent : null,
            $payload,
        );
    }

    public function supportsRefunds(): bool
    {
        return true;
    }

    public function refund(Payment $payment, Money $amount): string
    {
        $intent = $payment->getExternalCaptureId() ?? throw new \RuntimeException('Missing Stripe payment intent.');
        $refund = $this->client()->refunds->create(
            ['payment_intent' => $intent, 'amount' => $amount->amount()],
            ['idempotency_key' => 'refund_'.$payment->getId()->toRfc4122().'_'.$payment->getRefundedAmount()->amount().'_'.$amount->amount()],
        );

        return $refund->id;
    }

    private function client(): StripeClient
    {
        return $this->client ??= new StripeClient((string) $this->secretKey);
    }
}
