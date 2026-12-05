<?php

declare(strict_types=1);

namespace App\Order\Infrastructure\EventListener;

use App\Customer\Application\CustomerDataExportEvent;
use App\Order\Domain\Order;
use App\Order\Domain\OrderItem;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener]
final readonly class OrderDataExportListener
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function __invoke(CustomerDataExportEvent $event): void
    {
        $orders = $this->em->getRepository(Order::class)->findBy(['customer' => $event->customer], ['placedAt' => 'ASC']);
        $event->data['orders'] = array_map(static fn (Order $o): array => [
            'number' => $o->getNumber(),
            'placedAt' => $o->getPlacedAt()->format(\DATE_ATOM),
            'state' => $o->getState(),
            'total' => $o->getTotal()->jsonSerialize(),
            'billingAddress' => $o->getBillingAddress()->toArray(),
            'shippingAddress' => $o->getShippingAddress()->toArray(),
            'items' => array_values(array_map(static fn (OrderItem $i): array => ['sku' => $i->getSku(), 'name' => $i->getName(), 'quantity' => $i->getQuantity(), 'total' => $i->getTotal()->jsonSerialize()], $o->getItems()->toArray())),
            'acceptedLegalTexts' => $o->getAcceptedLegalTexts(),
        ], $orders);
    }
}
