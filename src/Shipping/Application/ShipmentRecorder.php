<?php

declare(strict_types=1);

namespace App\Shipping\Application;

use App\Order\Domain\Order;
use App\Shipping\Domain\Carrier;
use App\Shipping\Domain\Shipment;
use App\Shipping\Domain\ShippingMethod;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;

/**
 * Public API of the Shipping module to record parcels for an order.
 */
final readonly class ShipmentRecorder
{
    public function __construct(
        private EntityManagerInterface $em,
        private ShippingCalculator $methods,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @param list<array{orderItemId: string, sku: string, name: string, quantity: int}> $items
     */
    public function record(Order $order, ?Carrier $carrier, ?string $trackingNumber, array $items): Shipment
    {
        $method = $this->methods->method($order->getShippingMethodCode());
        $carrier ??= $method?->getCarrier() ?? Carrier::Other;
        $trackingUrl = null;
        if (null !== $trackingNumber && '' !== $trackingNumber) {
            $trackingUrl = $method instanceof ShippingMethod && $method->getCarrier() === $carrier
                ? $method->trackingUrl($trackingNumber)
                : (null === $carrier->defaultTrackingUrl() ? null : str_replace('{tracking}', rawurlencode($trackingNumber), $carrier->defaultTrackingUrl()));
        }

        $shipment = new Shipment($order, $carrier, $trackingNumber, $trackingUrl, $items, $this->clock->now());
        $this->em->persist($shipment);

        return $shipment;
    }

    /**
     * @return list<Shipment>
     */
    public function shipmentsOf(Order $order): array
    {
        return $this->em->getRepository(Shipment::class)->findBy(['order' => $order], ['shippedAt' => 'ASC']);
    }
}
