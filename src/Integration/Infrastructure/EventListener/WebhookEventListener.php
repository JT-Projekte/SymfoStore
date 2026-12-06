<?php

declare(strict_types=1);

namespace App\Integration\Infrastructure\EventListener;

use App\Integration\Application\Message\DispatchWebhooks;
use App\Order\Domain\Event\OrderCancelled;
use App\Order\Domain\Event\OrderCompleted;
use App\Order\Domain\Event\OrderEvent;
use App\Order\Domain\Event\OrderPaid;
use App\Order\Domain\Event\OrderPlaced;
use App\Order\Domain\Event\OrderRefunded;
use App\Order\Domain\Event\OrderShipped;
use App\Order\Domain\Event\ReturnRequested;
use Psr\Clock\ClockInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Domain events → webhook dispatch (async, never inside the order transaction).
 */
final readonly class WebhookEventListener
{
    private const array EVENTS = [
        OrderPlaced::class => 'order.placed',
        OrderPaid::class => 'order.paid',
        OrderShipped::class => 'order.shipped',
        OrderCompleted::class => 'order.completed',
        OrderCancelled::class => 'order.cancelled',
        OrderRefunded::class => 'order.refunded',
        ReturnRequested::class => 'order.return_requested',
    ];

    public function __construct(
        private MessageBusInterface $bus,
        private ClockInterface $clock,
    ) {
    }

    #[AsEventListener(event: OrderPlaced::class)]
    #[AsEventListener(event: OrderPaid::class)]
    #[AsEventListener(event: OrderShipped::class)]
    #[AsEventListener(event: OrderCompleted::class)]
    #[AsEventListener(event: OrderCancelled::class)]
    #[AsEventListener(event: OrderRefunded::class)]
    #[AsEventListener(event: ReturnRequested::class)]
    public function __invoke(OrderEvent $event): void
    {
        $name = self::EVENTS[$event::class] ?? null;
        if (null !== $name) {
            $this->bus->dispatch(new DispatchWebhooks($name, $event->orderId, $this->clock->now()->format(\DATE_ATOM)));
        }
    }
}
