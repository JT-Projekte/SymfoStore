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
 * Electronic withdrawal function (§ 356a BGB n. F. / EU Directive 2023/2673): customers declare
 * the withdrawal online; the declaration is recorded with timestamp and confirmed by email.
 */
final readonly class WithdrawalService
{
    public const int PERIOD_DAYS = 14;

    public function __construct(
        private EntityManagerInterface $em,
        private ClockInterface $clock,
    ) {
    }

    /**
     * Items that can be withdrawn: shipped physical goods (and digital items without the
     * customer's early-delivery consent), minus per-product exclusions.
     *
     * @return list<OrderItem>
     */
    public function withdrawableItems(Order $order): array
    {
        if ($order->isCancelled()) {
            return [];
        }

        return array_values(array_filter($order->getItems()->toArray(), static fn (OrderItem $item): bool => !$item->isWithdrawalExcluded()
            && (!$item->isDigital() || !$order->getDigitalContentConsentAt() instanceof \DateTimeImmutable)));
    }

    /**
     * Rough indication for the customer – the merchant makes the final assessment.
     */
    public function isProbablyWithinPeriod(Order $order): bool
    {
        $start = $order->getPaidAt() ?? $order->getPlacedAt();

        // 14 days from delivery; delivery date is unknown, so allow a generous buffer for shipping.
        return $this->clock->now() <= $start->modify(\sprintf('+%d days', self::PERIOD_DAYS + 14));
    }

    /**
     * @param array<string, int> $quantities order item id => quantity
     */
    public function declare(Order $order, array $quantities, ?string $reason, string $channel): OrderReturn
    {
        $items = [];
        foreach ($this->withdrawableItems($order) as $item) {
            $quantity = min($item->getQuantity(), max(0, $quantities[$item->getId()->toRfc4122()] ?? 0));
            if ($quantity > 0) {
                $items[] = ['orderItemId' => $item->getId()->toRfc4122(), 'sku' => $item->getSku(), 'name' => $item->getName(), 'quantity' => $quantity];
            }
        }
        if ([] === $items) {
            throw new \DomainException('withdrawal.error.no_items');
        }

        $now = $this->clock->now();
        $return = new OrderReturn($order, OrderReturn::TYPE_WITHDRAWAL, $items, null === $reason || '' === trim($reason) ? null : mb_substr(trim($reason), 0, 2000), $channel, $now);
        $this->em->persist($return);
        $order->log(OrderHistoryEntry::TYPE_STATE, 'history.withdrawal_declared', $now, $order->getEmail(), ['items' => \count($items)]);
        $order->record(new ReturnRequested($order->getId()->toRfc4122(), $order->getNumber(), $return->getId()->toRfc4122()));
        $this->em->flush();

        return $return;
    }

    /**
     * @return list<OrderReturn>
     */
    public function returnsOf(Order $order): array
    {
        return $this->em->getRepository(OrderReturn::class)->findBy(['order' => $order], ['requestedAt' => 'ASC']);
    }

    public function findOrderForGuest(string $number, string $email): ?Order
    {
        $order = $this->em->getRepository(Order::class)->findOneBy(['number' => trim($number)]);

        return $order instanceof Order && hash_equals($order->getEmail(), mb_strtolower(trim($email))) ? $order : null;
    }
}
