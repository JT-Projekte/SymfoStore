<?php

declare(strict_types=1);

namespace App\Integration\Infrastructure\Messenger;

use App\Integration\Application\Message\DeliverWebhook;
use App\Integration\Application\Message\DispatchWebhooks;
use App\Integration\Application\OrderRepresentation;
use App\Integration\Domain\WebhookEndpoint;
use App\Order\Domain\Order;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Uid\Uuid;

#[AsMessageHandler]
final readonly class DispatchWebhooksHandler
{
    public function __construct(
        private EntityManagerInterface $em,
        private MessageBusInterface $bus,
    ) {
    }

    public function __invoke(DispatchWebhooks $message): void
    {
        $endpoints = array_filter(
            $this->em->getRepository(WebhookEndpoint::class)->findBy(['active' => true]),
            static fn (WebhookEndpoint $e): bool => $e->subscribesTo($message->event),
        );
        if ([] === $endpoints) {
            return;
        }
        $order = $this->em->find(Order::class, Uuid::fromString($message->orderId));
        if (!$order instanceof Order) {
            return;
        }
        $deliveryId = Uuid::v7()->toRfc4122();
        $body = json_encode([
            'id' => $deliveryId,
            'event' => $message->event,
            'occurredAt' => $message->occurredAt,
            'data' => OrderRepresentation::of($order),
        ], \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES);
        foreach ($endpoints as $endpoint) {
            $this->bus->dispatch(new DeliverWebhook($endpoint->getId()->toRfc4122(), $deliveryId, $message->event, $body));
        }
    }
}
