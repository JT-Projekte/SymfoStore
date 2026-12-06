<?php

declare(strict_types=1);

namespace App\Integration\Infrastructure\Messenger;

use App\Integration\Application\Message\DeliverWebhook;
use App\Integration\Domain\WebhookEndpoint;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Uid\Uuid;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * POSTs the event. Receivers verify "X-SymfoStore-Signature: sha256=<hmac>" over the raw
 * body with the endpoint secret. Non-2xx answers are retried (3×, growing delay).
 */
#[AsMessageHandler]
final readonly class DeliverWebhookHandler
{
    public function __construct(
        private EntityManagerInterface $em,
        private HttpClientInterface $http,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(DeliverWebhook $message): void
    {
        $endpoint = $this->em->find(WebhookEndpoint::class, Uuid::fromString($message->endpointId));
        if (!$endpoint instanceof WebhookEndpoint || !$endpoint->isActive()) {
            return;
        }
        $status = null;
        $error = null;
        try {
            $response = $this->http->request('POST', $endpoint->getUrl(), [
                'timeout' => 10,
                'max_redirects' => 0,
                'headers' => [
                    'Content-Type' => 'application/json',
                    'User-Agent' => 'SymfoStore-Webhooks/1.0',
                    'X-SymfoStore-Event' => $message->event,
                    'X-SymfoStore-Delivery' => $message->deliveryId,
                    'X-SymfoStore-Signature' => 'sha256='.hash_hmac('sha256', $message->body, $endpoint->getSecret()),
                ],
                'body' => $message->body,
            ]);
            $status = $response->getStatusCode();
            if ($status < 200 || $status >= 300) {
                $error = 'HTTP '.$status;
            }
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }
        $endpoint->recordDelivery($this->clock->now(), $status, $error);
        $this->em->flush();

        if (null !== $error) {
            throw new \RuntimeException(\sprintf('Webhook %s to %s failed: %s', $message->event, $endpoint->getUrl(), $error));
        }
    }
}
