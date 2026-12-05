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
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Simulated provider for development, demos and end-to-end tests. Its "hosted payment page"
 * sends an HMAC-signed notification through the same webhook pipeline as real providers.
 * Only available when PAYMENT_TEST_GATEWAY=1 (default in dev/test, never set it in production).
 */
final readonly class TestGateway implements PaymentGatewayInterface
{
    public function __construct(
        private UrlGeneratorInterface $urls,
        #[Autowire('%kernel.secret%')]
        private string $secret,
        #[Autowire('%env(bool:default::PAYMENT_TEST_GATEWAY)%')]
        private ?bool $enabled,
    ) {
    }

    public static function code(): string
    {
        return 'test';
    }

    public function isAvailable(): bool
    {
        return true === $this->enabled;
    }

    public function start(Payment $payment, PaymentUrls $urls): string
    {
        $payment->setExternalId('test_'.Uuid::v4()->toBase58());

        return $this->urls->generate('payment_test_page', [
            'payment' => $payment->getId()->toRfc4122(),
            'signature' => $this->sign($payment->getId()->toRfc4122()),
            'return' => $urls->returnUrl,
            'cancel' => $urls->cancelUrl,
        ], UrlGeneratorInterface::ABSOLUTE_URL);
    }

    public function handleReturn(Payment $payment, Request $request): void
    {
    }

    public function parseWebhook(Request $request): WebhookNotification
    {
        $payload = $request->getContent();
        if (!hash_equals($this->sign($payload), (string) $request->headers->get('X-Test-Signature'))) {
            throw new InvalidWebhook('Invalid signature.');
        }
        try {
            /** @var array{id?: string, type?: string, payment?: string} $data */
            $data = json_decode($payload, true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new InvalidWebhook('Invalid JSON.', 0, $e);
        }

        return new WebhookNotification(
            (string) ($data['id'] ?? ''),
            (string) ($data['type'] ?? ''),
            match ($data['type'] ?? '') {
                'payment.succeeded' => WebhookNotification::CAPTURED,
                'payment.failed' => WebhookNotification::FAILED,
                default => WebhookNotification::IGNORED,
            },
            $data['payment'] ?? null,
            null,
            'cap_'.($data['id'] ?? ''),
            $payload,
        );
    }

    public function supportsRefunds(): bool
    {
        return true;
    }

    public function refund(Payment $payment, Money $amount): string
    {
        return 'test_refund_'.Uuid::v4()->toBase58();
    }

    public function sign(string $data): string
    {
        return hash_hmac('sha256', $data, $this->secret.'|test-gateway');
    }
}
