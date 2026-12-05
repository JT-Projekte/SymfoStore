<?php

declare(strict_types=1);

namespace App\Payment\Infrastructure\Gateway;

use App\Payment\Application\Gateway\InvalidWebhook;
use App\Payment\Application\Gateway\PaymentGatewayInterface;
use App\Payment\Application\Gateway\PaymentUrls;
use App\Payment\Application\Gateway\WebhookNotification;
use App\Payment\Domain\Payment;
use App\Shared\Domain\Money;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * PayPal Checkout (Orders API v2, redirect flow). Requires PAYPAL_CLIENT_ID,
 * PAYPAL_CLIENT_SECRET and PAYPAL_WEBHOOK_ID; PAYPAL_SANDBOX=1 uses the sandbox.
 * Webhook endpoint: /payment/webhook/paypal with PAYMENT.CAPTURE.COMPLETED and
 * PAYMENT.CAPTURE.DENIED. The order is captured when the customer returns, but it is
 * only marked as paid when the verified webhook arrives.
 */
final class PayPalGateway implements PaymentGatewayInterface
{
    private ?string $accessToken = null;

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        #[Autowire('%env(default::PAYPAL_CLIENT_ID)%')]
        private readonly ?string $clientId,
        #[Autowire('%env(default::PAYPAL_CLIENT_SECRET)%')]
        private readonly ?string $clientSecret,
        #[Autowire('%env(default::PAYPAL_WEBHOOK_ID)%')]
        private readonly ?string $webhookId,
        #[Autowire('%env(bool:default::PAYPAL_SANDBOX)%')]
        private readonly ?bool $sandbox,
    ) {
    }

    public static function code(): string
    {
        return 'paypal';
    }

    public function isAvailable(): bool
    {
        return '' !== (string) $this->clientId && '' !== (string) $this->clientSecret && '' !== (string) $this->webhookId;
    }

    public function start(Payment $payment, PaymentUrls $urls): string
    {
        $order = $payment->getOrder();
        $response = $this->api('POST', '/v2/checkout/orders', [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'reference_id' => $payment->getId()->toRfc4122(),
                'custom_id' => $payment->getId()->toRfc4122(),
                'invoice_id' => $order->getNumber(),
                'amount' => ['currency_code' => $payment->getAmount()->currency(), 'value' => $payment->getAmount()->toDecimal()],
            ]],
            'payment_source' => ['paypal' => ['experience_context' => [
                'return_url' => $urls->returnUrl,
                'cancel_url' => $urls->cancelUrl,
                'user_action' => 'PAY_NOW',
                'shipping_preference' => 'NO_SHIPPING',
                'locale' => 'en' === $order->getLocale() ? 'en-DE' : 'de-DE',
            ]]],
        ], ['PayPal-Request-Id' => 'order-'.$payment->getId()->toRfc4122()]);

        $payment->setExternalId((string) ($response['id'] ?? ''));
        foreach ($response['links'] ?? [] as $link) {
            if (\in_array($link['rel'] ?? '', ['payer-action', 'approve'], true)) {
                return (string) $link['href'];
            }
        }

        throw new \RuntimeException('PayPal did not return an approval link.');
    }

    public function handleReturn(Payment $payment, Request $request): void
    {
        $orderId = $payment->getExternalId();
        if (null === $orderId || $request->query->getString('token') !== $orderId) {
            return;
        }
        $response = $this->api('POST', '/v2/checkout/orders/'.rawurlencode($orderId).'/capture', [], ['PayPal-Request-Id' => 'capture-'.$payment->getId()->toRfc4122()]);
        $capture = $response['purchase_units'][0]['payments']['captures'][0]['id'] ?? null;
        if (\is_string($capture)) {
            $payment->setExternalCaptureId($capture);
        }
    }

    public function parseWebhook(Request $request): WebhookNotification
    {
        $payload = $request->getContent();
        try {
            /** @var array{id?: string, event_type?: string, resource?: array<string, mixed>} $event */
            $event = json_decode($payload, true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new InvalidWebhook('Invalid JSON.', 0, $e);
        }

        $verification = $this->api('POST', '/v1/notifications/verify-webhook-signature', [
            'auth_algo' => $request->headers->get('PAYPAL-AUTH-ALGO'),
            'cert_url' => $request->headers->get('PAYPAL-CERT-URL'),
            'transmission_id' => $request->headers->get('PAYPAL-TRANSMISSION-ID'),
            'transmission_sig' => $request->headers->get('PAYPAL-TRANSMISSION-SIG'),
            'transmission_time' => $request->headers->get('PAYPAL-TRANSMISSION-TIME'),
            'webhook_id' => $this->webhookId,
            'webhook_event' => $event,
        ]);
        if ('SUCCESS' !== ($verification['verification_status'] ?? null)) {
            throw new InvalidWebhook('PayPal webhook signature could not be verified.');
        }

        $resource = $event['resource'] ?? [];
        $type = (string) ($event['event_type'] ?? '');

        return new WebhookNotification(
            (string) ($event['id'] ?? ''),
            $type,
            match ($type) {
                'PAYMENT.CAPTURE.COMPLETED' => WebhookNotification::CAPTURED,
                'PAYMENT.CAPTURE.DENIED', 'PAYMENT.CAPTURE.DECLINED' => WebhookNotification::FAILED,
                default => WebhookNotification::IGNORED,
            },
            \is_string($resource['custom_id'] ?? null) ? $resource['custom_id'] : null,
            \is_string($resource['supplementary_data']['related_ids']['order_id'] ?? null) ? $resource['supplementary_data']['related_ids']['order_id'] : null,
            \is_string($resource['id'] ?? null) ? $resource['id'] : null,
            $payload,
        );
    }

    public function supportsRefunds(): bool
    {
        return true;
    }

    public function refund(Payment $payment, Money $amount): string
    {
        $capture = $payment->getExternalCaptureId() ?? throw new \RuntimeException('Missing PayPal capture id.');
        $response = $this->api('POST', '/v2/payments/captures/'.rawurlencode($capture).'/refund', [
            'amount' => ['currency_code' => $amount->currency(), 'value' => $amount->toDecimal()],
        ], ['PayPal-Request-Id' => 'refund-'.$payment->getId()->toRfc4122().'-'.$payment->getRefundedAmount()->amount()]);

        return (string) ($response['id'] ?? '');
    }

    /**
     * @param array<string, mixed>  $body
     * @param array<string, string> $headers
     *
     * @return array<string, mixed>
     */
    private function api(string $method, string $path, array $body, array $headers = []): array
    {
        $response = $this->httpClient->request($method, $this->baseUrl().$path, [
            'auth_bearer' => $this->token(),
            'headers' => $headers + ['Content-Type' => 'application/json', 'Prefer' => 'return=representation'],
            'body' => [] === $body ? '{}' : json_encode($body, \JSON_THROW_ON_ERROR),
            'timeout' => 20,
        ]);

        /** @var array<string, mixed> */
        return $response->toArray();
    }

    private function token(): string
    {
        if (null !== $this->accessToken) {
            return $this->accessToken;
        }
        $data = $this->httpClient->request('POST', $this->baseUrl().'/v1/oauth2/token', [
            'auth_basic' => [(string) $this->clientId, (string) $this->clientSecret],
            'body' => ['grant_type' => 'client_credentials'],
            'timeout' => 20,
        ])->toArray();

        return $this->accessToken = (string) ($data['access_token'] ?? '');
    }

    private function baseUrl(): string
    {
        return false === $this->sandbox ? 'https://api-m.paypal.com' : 'https://api-m.sandbox.paypal.com';
    }
}
