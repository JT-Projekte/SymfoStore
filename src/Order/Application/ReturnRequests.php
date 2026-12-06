<?php

declare(strict_types=1);

namespace App\Order\Application;

use App\Order\Domain\Event\ReturnRequested;
use App\Order\Domain\Order;
use App\Order\Domain\OrderHistoryEntry;
use App\Order\Domain\OrderItem;
use App\Order\Domain\OrderReturn;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;

/**
 * Return requests (RMA) from the customer account – e.g. defects (statutory warranty)
 * or wrong deliveries. Withdrawals have their own flow (WithdrawalService).
 */
final readonly class ReturnRequests
{
    public const array REASONS = ['defect', 'damaged', 'wrong_item', 'other'];

    public function __construct(
        private EntityManagerInterface $em,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @return list<OrderItem> shipped physical items
     */
    public function returnableItems(Order $order): array
    {
        if ($order->isCancelled() || !$order->isPaid()) {
            return [];
        }

        return array_values(array_filter($order->getItems()->toArray(), static fn (OrderItem $i): bool => !$i->isDigital() && $i->getShippedQuantity() > 0));
    }

    /**
     * @param array<string, int> $quantities order item id => quantity
     */
    public function request(Order $order, array $quantities, string $reason, ?string $comment): OrderReturn
    {
        if (!\in_array($reason, self::REASONS, true)) {
            throw new \DomainException('return.error.reason');
        }
        $items = [];
        foreach ($this->returnableItems($order) as $item) {
            $quantity = min($item->getShippedQuantity(), max(0, $quantities[$item->getId()->toRfc4122()] ?? 0));
            if ($quantity > 0) {
                $items[] = ['orderItemId' => $item->getId()->toRfc4122(), 'sku' => $item->getSku(), 'name' => $item->getName(), 'quantity' => $quantity];
            }
        }
        if ([] === $items) {
            throw new \DomainException('withdrawal.error.no_items');
        }
        $now = $this->clock->now();
        $text = $reason.(null === $comment || '' === trim($comment) ? '' : ': '.mb_substr(trim($comment), 0, 2000));
        $return = new OrderReturn($order, OrderReturn::TYPE_RETURN, $items, $text, 'account', $now);
        $this->em->persist($return);
        $order->log(OrderHistoryEntry::TYPE_STATE, 'history.return_requested', $now, $order->getEmail(), ['reason' => $reason]);
        $order->record(new ReturnRequested($order->getId()->toRfc4122(), $order->getNumber(), $return->getId()->toRfc4122()));
        $this->em->flush();

        return $return;
    }
}
