<?php

declare(strict_types=1);

namespace App\Payment\Application;

use App\Order\Application\InvoiceIssuer;
use App\Order\Application\OrderWorkflow;
use App\Order\Domain\Event\OrderRefunded;
use App\Order\Domain\Invoice;
use App\Order\Domain\Order;
use App\Order\Domain\OrderHistoryEntry;
use App\Payment\Application\Gateway\InvalidWebhook;
use App\Payment\Application\Gateway\PaymentGatewayRegistry;
use App\Payment\Application\Gateway\PaymentUrls;
use App\Payment\Application\Gateway\WebhookNotification;
use App\Payment\Domain\Event\PaymentCaptured;
use App\Payment\Domain\Event\PaymentFailed;
use App\Payment\Domain\Payment;
use App\Payment\Domain\PaymentMethod;
use App\Payment\Domain\PaymentWebhookEvent;
use App\Shared\Domain\Money;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Workflow\WorkflowInterface;

/**
 * Public API of the Payment module. The verified webhook is the only source of truth
 * for "paid" (except prepayment, which the merchant confirms in the admin).
 */
final readonly class PaymentProcessor
{
    public function __construct(
        private EntityManagerInterface $em,
        private PaymentGatewayRegistry $gateways,
        #[Target('payment')]
        private WorkflowInterface $paymentStateMachine,
        private OrderWorkflow $orders,
        private InvoiceIssuer $invoices,
        private ClockInterface $clock,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @return list<PaymentMethod> active methods whose gateway is configured
     */
    public function availableMethods(): array
    {
        $methods = $this->em->getRepository(PaymentMethod::class)->findBy(['active' => true], ['position' => 'ASC']);

        return array_values(array_filter($methods, fn (PaymentMethod $m): bool => $this->gateways->isAvailable($m->getGateway())));
    }

    public function method(string $code): ?PaymentMethod
    {
        foreach ($this->availableMethods() as $method) {
            if ($method->getCode() === $code) {
                return $method;
            }
        }

        return null;
    }

    public function createPayment(Order $order, PaymentMethod $method): Payment
    {
        $payment = new Payment($order, $method->getCode(), $method->getGateway(), $order->getTotal());
        $this->em->persist($payment);

        return $payment;
    }

    public function latestPayment(Order $order): ?Payment
    {
        return $this->em->getRepository(Payment::class)->findOneBy(['order' => $order], ['createdAt' => 'DESC']);
    }

    /**
     * Starts the provider flow; returns the redirect URL or null (offline payment).
     */
    public function start(Payment $payment, PaymentUrls $urls): ?string
    {
        $url = $this->gateways->get($payment->getGateway())->start($payment, $urls);
        $this->em->flush();

        return $url;
    }

    public function handleReturn(Payment $payment, Request $request): void
    {
        try {
            $this->gateways->get($payment->getGateway())->handleReturn($payment, $request);
            $this->em->flush();
        } catch (\Throwable $e) {
            // The webhook remains authoritative; a failing return call must not break the thank-you page.
            $this->logger->warning('Payment return handling failed.', ['payment' => $payment->getId()->toRfc4122(), 'exception' => $e]);
        }
    }

    /**
     * Verifies and processes a provider notification exactly once.
     *
     * @return bool false when the event was a duplicate or not relevant
     *
     * @throws InvalidWebhook
     */
    public function handleWebhook(string $gatewayCode, Request $request): bool
    {
        if (!$this->gateways->isAvailable($gatewayCode)) {
            throw new InvalidWebhook('Gateway not available.');
        }
        $notification = $this->gateways->get($gatewayCode)->parseWebhook($request);
        if ('' === $notification->eventId) {
            throw new InvalidWebhook('Missing event id.');
        }

        try {
            return $this->em->wrapInTransaction(function () use ($gatewayCode, $notification): bool {
                $event = new PaymentWebhookEvent($gatewayCode, $notification->eventId, mb_substr($notification->type, 0, 100), $notification->payload, $this->clock->now());
                $this->em->persist($event);
                $this->em->flush(); // unique (gateway, event id) → duplicates fail here

                $payment = $this->findPayment($gatewayCode, $notification);
                $handled = false;
                if ($payment instanceof Payment) {
                    $handled = match ($notification->kind) {
                        WebhookNotification::CAPTURED => $this->capture($payment, $notification->captureId, $gatewayCode),
                        WebhookNotification::FAILED => $this->fail($payment, $notification->type),
                        default => false,
                    };
                }
                $event->markProcessed($this->clock->now());
                $this->em->flush();

                return $handled;
            });
        } catch (UniqueConstraintViolationException) {
            $this->logger->info('Duplicate payment webhook ignored.', ['gateway' => $gatewayCode, 'event' => $notification->eventId]);

            return false;
        }
    }

    /**
     * Marks the payment as captured and the order as paid. Idempotent.
     */
    public function capture(Payment $payment, ?string $captureId, string $author = 'system'): bool
    {
        if (!$this->paymentStateMachine->can($payment, 'capture')) {
            return false;
        }
        $order = $payment->getOrder();
        if ($order->isCancelled()) {
            // Paid after cancellation (e.g. late bank transfer): keep the money visible for a manual refund.
            $order->log(OrderHistoryEntry::TYPE_PAYMENT, 'history.payment_after_cancel', $this->clock->now(), $author, ['amount' => $payment->getAmount()->toDecimal()]);
        }

        if (null !== $captureId) {
            $payment->setExternalCaptureId($captureId);
        }
        $this->paymentStateMachine->apply($payment, 'capture');
        $order->setPaymentState($payment->getState());
        $order->log(OrderHistoryEntry::TYPE_PAYMENT, 'history.payment_captured', $this->clock->now(), $author, ['amount' => $payment->getAmount()->toDecimal(), 'method' => $payment->getMethodCode()]);
        $order->record(new PaymentCaptured($payment->getId()->toRfc4122(), $order->getId()->toRfc4122(), $payment->getAmount()->amount()));

        if (!$order->isCancelled() && $this->orders->can($order, 'pay')) {
            $this->orders->markPaid($order, $author);
        }
        $this->em->flush();

        return true;
    }

    /**
     * Payment failed or expired: the unpaid order is cancelled and its stock released.
     */
    public function fail(Payment $payment, string $reason, string $author = 'system'): bool
    {
        if (!$this->paymentStateMachine->can($payment, 'fail')) {
            return false;
        }
        $this->paymentStateMachine->apply($payment, 'fail');
        $order = $payment->getOrder();
        $order->setPaymentState($payment->getState());
        $order->log(OrderHistoryEntry::TYPE_PAYMENT, 'history.payment_failed', $this->clock->now(), $author, ['reason' => $reason]);
        $order->record(new PaymentFailed($payment->getId()->toRfc4122(), $order->getId()->toRfc4122(), $reason));
        if ($this->orders->can($order, 'cancel') && !$order->isPaid()) {
            $this->orders->cancel($order, 'payment_failed', $author);
        }
        $this->em->flush();

        return true;
    }

    /**
     * Refunds money through the gateway (or records a manual transfer) and issues a credit note.
     */
    public function refund(Order $order, Money $amount, string $reason, string $author): void
    {
        $payment = $this->latestPayment($order);
        if (!$payment instanceof Payment || !\in_array($payment->getState(), ['paid', 'partially_refunded'], true)) {
            throw new \DomainException('order.error.not_refundable');
        }
        if (!$amount->isPositive() || $amount->isGreaterThan($payment->getRefundableAmount())) {
            throw new \DomainException('order.error.refund_amount');
        }

        $gateway = $this->gateways->get($payment->getGateway());
        $refundId = $gateway->supportsRefunds() ? $gateway->refund($payment, $amount) : 'manual';

        $payment->registerRefund($amount);
        $this->paymentStateMachine->apply($payment, $payment->isFullyRefunded() ? 'refund' : 'refund_partially');
        $order->setPaymentState($payment->getState());
        $order->addRefund($amount);
        $order->log(OrderHistoryEntry::TYPE_PAYMENT, 'history.refunded', $this->clock->now(), $author, ['amount' => $amount->toDecimal(), 'reference' => $refundId, 'reason' => $reason]);
        $this->em->flush();

        $creditNote = null;
        if ($this->invoices->invoiceOf($order) instanceof Invoice) {
            $creditNote = $this->invoices->issueCreditNote($order, $amount, $reason);
        }
        $order->record(new OrderRefunded($order->getId()->toRfc4122(), $order->getNumber(), $amount->amount(), $creditNote?->getId()->toRfc4122()));
        $this->em->flush();
    }

    private function findPayment(string $gatewayCode, WebhookNotification $notification): ?Payment
    {
        if (null !== $notification->paymentId && Uuid::isValid($notification->paymentId)) {
            $payment = $this->em->find(Payment::class, Uuid::fromString($notification->paymentId));
            if ($payment instanceof Payment && $payment->getGateway() === $gatewayCode) {
                return $payment;
            }
        }
        if (null !== $notification->externalId) {
            return $this->em->getRepository(Payment::class)->findOneBy(['gateway' => $gatewayCode, 'externalId' => $notification->externalId]);
        }

        return null;
    }
}
