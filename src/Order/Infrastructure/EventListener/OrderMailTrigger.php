<?php

declare(strict_types=1);

namespace App\Order\Infrastructure\EventListener;

use App\Order\Application\Message\IssueInvoice;
use App\Order\Application\Message\SendOrderMail;
use App\Order\Domain\Event\InvoiceIssued;
use App\Order\Domain\Event\OrderCancelled;
use App\Order\Domain\Event\OrderPaid;
use App\Order\Domain\Event\OrderPartiallyShipped;
use App\Order\Domain\Event\OrderPlaced;
use App\Order\Domain\Event\OrderRefunded;
use App\Order\Domain\Event\OrderShipped;
use App\Order\Domain\Event\ReturnRequested;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Maps order domain events to async work (invoice, mails). Runs inside Doctrine's postFlush,
 * therefore only dispatches messages (ADR 0004).
 */
final readonly class OrderMailTrigger
{
    public function __construct(private MessageBusInterface $bus)
    {
    }

    #[AsEventListener]
    public function onPlaced(OrderPlaced $event): void
    {
        $this->bus->dispatch(new SendOrderMail($event->orderId, SendOrderMail::CONFIRMATION));
    }

    #[AsEventListener]
    public function onPaid(OrderPaid $event): void
    {
        $this->bus->dispatch(new IssueInvoice($event->orderId));
    }

    #[AsEventListener]
    public function onInvoiceIssued(InvoiceIssued $event): void
    {
        $this->bus->dispatch(new SendOrderMail($event->orderId, SendOrderMail::PAYMENT_RECEIVED, $event->invoiceId));
    }

    #[AsEventListener]
    public function onShipped(OrderShipped $event): void
    {
        $this->bus->dispatch(new SendOrderMail($event->orderId, SendOrderMail::SHIPPED, $event->shipmentId));
    }

    #[AsEventListener]
    public function onPartiallyShipped(OrderPartiallyShipped $event): void
    {
        $this->bus->dispatch(new SendOrderMail($event->orderId, SendOrderMail::SHIPPED, $event->shipmentId));
    }

    #[AsEventListener]
    public function onCancelled(OrderCancelled $event): void
    {
        $this->bus->dispatch(new SendOrderMail($event->orderId, SendOrderMail::CANCELLED));
    }

    #[AsEventListener]
    public function onRefunded(OrderRefunded $event): void
    {
        $this->bus->dispatch(new SendOrderMail($event->orderId, SendOrderMail::REFUNDED, $event->creditNoteId));
    }

    #[AsEventListener]
    public function onReturnRequested(ReturnRequested $event): void
    {
        $this->bus->dispatch(new SendOrderMail($event->orderId, SendOrderMail::WITHDRAWAL, $event->returnId));
    }
}
