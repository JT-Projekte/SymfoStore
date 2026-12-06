<?php

declare(strict_types=1);

namespace App\Order\Application;

use App\Inventory\Application\StockReservations;
use App\Order\Domain\Event\OrderCancelled;
use App\Order\Domain\Event\OrderCompleted;
use App\Order\Domain\Event\OrderPaid;
use App\Order\Domain\Event\OrderPartiallyShipped;
use App\Order\Domain\Event\OrderReturned;
use App\Order\Domain\Event\OrderShipped;
use App\Order\Domain\Order;
use App\Order\Domain\OrderHistoryEntry;
use App\Shipping\Application\ShipmentRecorder;
use App\Shipping\Domain\Carrier;
use App\Shipping\Domain\Shipment;
use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\Workflow\Transition;
use Symfony\Component\Workflow\WorkflowInterface;

/**
 * The only way to change the state of an order. Each method applies the Symfony Workflow
 * transition(s), writes the order history and records the matching domain event.
 * Callers flush (usually inside a transaction).
 */
final readonly class OrderWorkflow
{
    public function __construct(
        #[Target('order')]
        private WorkflowInterface $orderStateMachine,
        #[Target('order_shipping')]
        private WorkflowInterface $shippingStateMachine,
        private StockReservations $stock,
        private ShipmentRecorder $shipments,
        private ClockInterface $clock,
        private DigitalDelivery $digital,
    ) {
    }

    public function can(Order $order, string $transition): bool
    {
        return $this->orderStateMachine->can($order, $transition);
    }

    public function canShip(Order $order): bool
    {
        return 'processing' === $order->getState() && !$order->isFullyShipped();
    }

    /**
     * Payment confirmed → paid → processing. Digital-only orders are delivered immediately.
     */
    public function markPaid(Order $order, string $author = 'system'): void
    {
        $now = $this->clock->now();
        $this->orderStateMachine->apply($order, 'pay');
        $order->markPaidAt($now);
        $order->log(OrderHistoryEntry::TYPE_STATE, 'history.paid', $now, $author);
        $order->record(new OrderPaid($order->getId()->toRfc4122(), $order->getNumber()));
        $this->digital->assignLicenseKeys($order);

        $this->orderStateMachine->apply($order, 'process');
        $order->log(OrderHistoryEntry::TYPE_STATE, 'history.processing', $now, $author);

        if (!$order->requiresShipping()) {
            $this->shippingStateMachine->apply($order, 'ship');
            $this->shippingStateMachine->apply($order, 'deliver');
            $this->orderStateMachine->apply($order, 'ship');
            $this->orderStateMachine->apply($order, 'complete');
            $order->log(OrderHistoryEntry::TYPE_SHIPMENT, 'history.digital_delivery', $now, $author);
            $order->record(new OrderShipped($order->getId()->toRfc4122(), $order->getNumber()));
            $order->record(new OrderCompleted($order->getId()->toRfc4122(), $order->getNumber()));
        }
    }

    /**
     * Cancels the order and releases reserved stock. Refunds are handled by the PaymentProcessor.
     */
    public function cancel(Order $order, string $reason, string $author = 'system'): void
    {
        $now = $this->clock->now();
        $this->orderStateMachine->apply($order, 'cancel');
        $order->markCancelledAt($now);
        $this->stock->releaseOrder($order->getId());
        $order->log(OrderHistoryEntry::TYPE_STATE, 'history.cancelled', $now, $author, ['reason' => $reason]);
        $order->record(new OrderCancelled($order->getId()->toRfc4122(), $order->getNumber()));
    }

    /**
     * Ships (part of) the order. $quantities maps order item ids to quantities; an empty
     * array ships everything that is still open.
     *
     * @param array<string, int> $quantities
     */
    public function ship(Order $order, array $quantities, ?Carrier $carrier, ?string $trackingNumber, string $author = 'system'): Shipment
    {
        if (!$this->canShip($order)) {
            throw new \DomainException('order.error.cannot_ship');
        }

        $items = [];
        foreach ($order->getItems() as $item) {
            $quantity = [] === $quantities ? $item->getOpenQuantity() : ($quantities[$item->getId()->toRfc4122()] ?? 0);
            if ($quantity <= 0) {
                continue;
            }
            $item->ship($quantity);
            if (null !== $item->getVariantId()) {
                $this->stock->commit($order->getId(), $item->getVariantId(), $quantity);
            }
            $items[] = ['orderItemId' => $item->getId()->toRfc4122(), 'sku' => $item->getSku(), 'name' => $item->getName(), 'quantity' => $quantity];
        }
        if ([] === $items) {
            throw new \DomainException('order.error.nothing_to_ship');
        }

        $now = $this->clock->now();
        $shipment = $this->shipments->record($order, $carrier, $trackingNumber, $items);

        if ($order->isFullyShipped()) {
            $this->shippingStateMachine->apply($order, 'ship');
            $this->orderStateMachine->apply($order, 'ship');
            $order->log(OrderHistoryEntry::TYPE_SHIPMENT, 'history.shipped', $now, $author, ['tracking' => $trackingNumber]);
            $order->record(new OrderShipped($order->getId()->toRfc4122(), $order->getNumber(), $shipment->getId()->toRfc4122()));
        } else {
            $this->shippingStateMachine->apply($order, 'ship_partially');
            $order->log(OrderHistoryEntry::TYPE_SHIPMENT, 'history.partially_shipped', $now, $author, ['tracking' => $trackingNumber]);
            $order->record(new OrderPartiallyShipped($order->getId()->toRfc4122(), $order->getNumber(), $shipment->getId()->toRfc4122()));
        }

        return $shipment;
    }

    public function complete(Order $order, string $author = 'system'): void
    {
        $now = $this->clock->now();
        if ($this->shippingStateMachine->can($order, 'deliver')) {
            $this->shippingStateMachine->apply($order, 'deliver');
        }
        $this->orderStateMachine->apply($order, 'complete');
        $order->log(OrderHistoryEntry::TYPE_STATE, 'history.completed', $now, $author);
        $order->record(new OrderCompleted($order->getId()->toRfc4122(), $order->getNumber()));
    }

    public function markReturned(Order $order, string $author = 'system'): void
    {
        $now = $this->clock->now();
        $this->orderStateMachine->apply($order, 'return');
        foreach ($order->getItems() as $item) {
            if (null !== $item->getVariantId() && $item->getShippedQuantity() > 0) {
                $this->stock->restock($item->getVariantId(), $item->getShippedQuantity());
            }
        }
        $order->log(OrderHistoryEntry::TYPE_STATE, 'history.returned', $now, $author);
        $order->record(new OrderReturned($order->getId()->toRfc4122(), $order->getNumber()));
    }

    public function addNote(Order $order, string $note, string $author, bool $internal = true): void
    {
        $order->log(OrderHistoryEntry::TYPE_NOTE, 'history.note', $this->clock->now(), $author, ['note' => mb_substr(trim($note), 0, 2000)], $internal);
    }

    /**
     * @return list<string> transitions of the order state machine currently possible
     */
    public function enabledTransitions(Order $order): array
    {
        return array_values(array_map(static fn (Transition $t): string => $t->getName(), $this->orderStateMachine->getEnabledTransitions($order)));
    }
}
