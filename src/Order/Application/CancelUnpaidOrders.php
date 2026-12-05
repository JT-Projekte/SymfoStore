<?php

declare(strict_types=1);

namespace App\Order\Application;

use App\Order\Domain\Order;
use App\Payment\Application\PaymentProcessor;
use App\Payment\Domain\Payment;
use App\Settings\Application\ShopSettingsProvider;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;

/**
 * Cancels unpaid orders after the configured period (default 7 days) and releases their stock.
 */
final readonly class CancelUnpaidOrders
{
    public function __construct(
        private EntityManagerInterface $em,
        private PaymentProcessor $payments,
        private ShopSettingsProvider $settings,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @return list<string> numbers of the cancelled orders
     */
    public function run(): array
    {
        $days = $this->settings->get()->unpaidOrderCancelDays;
        $deadline = $this->clock->now()->modify(\sprintf('-%d days', $days));

        /** @var list<Order> $orders */
        $orders = $this->em->createQueryBuilder()
            ->select('o')
            ->from(Order::class, 'o')
            ->where('o.state = :new')
            ->andWhere('o.paymentState = :open')
            ->andWhere('o.placedAt < :deadline')
            ->setParameter('new', 'new')
            ->setParameter('open', 'open')
            ->setParameter('deadline', $deadline)
            ->setMaxResults(200)
            ->getQuery()
            ->getResult();

        $cancelled = [];
        foreach ($orders as $order) {
            $payment = $this->payments->latestPayment($order);
            if ($payment instanceof Payment) {
                $this->em->wrapInTransaction(fn (): bool => $this->payments->fail($payment, 'unpaid_after_'.$days.'_days'));
                $cancelled[] = $order->getNumber();
            }
        }

        return $cancelled;
    }
}
