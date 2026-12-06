<?php

declare(strict_types=1);

namespace App\Integration\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Integration\Api\OrderShipment;
use App\Order\Application\OrderWorkflow;
use App\Order\Domain\Order;
use App\Shipping\Domain\Carrier;
use App\Shipping\Domain\Shipment;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * @implements ProcessorInterface<OrderShipment, OrderShipment>
 */
final readonly class OrderShipmentProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $em,
        private OrderWorkflow $workflow,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): OrderShipment
    {
        \assert($data instanceof OrderShipment);
        $order = $this->em->getRepository(Order::class)->findOneBy(['number' => (string) ($uriVariables['number'] ?? '')]);
        if (!$order instanceof Order) {
            throw new NotFoundHttpException('Order not found.');
        }
        $quantities = [];
        foreach ($order->getItems() as $item) {
            $quantity = (int) ($data->items[$item->getSku()] ?? 0);
            if ($quantity > 0) {
                $quantities[$item->getId()->toRfc4122()] = min($quantity, $item->getOpenQuantity());
            }
        }
        if (!$this->workflow->canShip($order)) {
            throw new UnprocessableEntityHttpException('The order cannot be shipped (unpaid, cancelled or already shipped).');
        }
        if ([] !== $data->items && [] === $quantities) {
            throw new UnprocessableEntityHttpException('None of the given SKUs has open quantities.');
        }
        try {
            $shipment = $this->em->wrapInTransaction(fn (): Shipment => $this->workflow->ship($order, $quantities, Carrier::from($data->carrier), $data->trackingNumber, 'api'));
        } catch (\DomainException $e) {
            throw new UnprocessableEntityHttpException($e->getMessage(), $e);
        }
        $data->id = $shipment->getId()->toRfc4122();
        $data->shippedAt = $shipment->getShippedAt()->format(\DATE_ATOM);

        return $data;
    }
}
