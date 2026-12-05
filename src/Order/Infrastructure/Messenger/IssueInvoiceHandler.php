<?php

declare(strict_types=1);

namespace App\Order\Infrastructure\Messenger;

use App\Order\Application\InvoiceIssuer;
use App\Order\Application\Message\IssueInvoice;
use App\Order\Domain\Order;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Uid\Uuid;

#[AsMessageHandler]
final readonly class IssueInvoiceHandler
{
    public function __construct(
        private EntityManagerInterface $em,
        private InvoiceIssuer $invoices,
    ) {
    }

    public function __invoke(IssueInvoice $message): void
    {
        $order = $this->em->find(Order::class, Uuid::fromString($message->orderId));
        if ($order instanceof Order && $order->isPaid()) {
            $this->invoices->issueInvoice($order);
        }
    }
}
