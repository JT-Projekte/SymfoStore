<?php

declare(strict_types=1);

namespace App\Shipping\Domain;

use App\Order\Domain\Order;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * A parcel sent for an order (orders can be shipped partially).
 */
#[ORM\Entity]
#[ORM\Table(name: 'shipment')]
class Shipment
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: Order::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Order $order;

    #[ORM\Column(length: 20, enumType: Carrier::class)]
    private Carrier $carrier;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $trackingNumber;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $trackingUrl;

    /** @var list<array{orderItemId: string, sku: string, name: string, quantity: int}> */
    #[ORM\Column(type: 'json')]
    private array $items;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $shippedAt;

    /**
     * @param list<array{orderItemId: string, sku: string, name: string, quantity: int}> $items
     */
    public function __construct(Order $order, Carrier $carrier, ?string $trackingNumber, ?string $trackingUrl, array $items, \DateTimeImmutable $shippedAt)
    {
        $this->id = Uuid::v7();
        $this->order = $order;
        $this->carrier = $carrier;
        $this->trackingNumber = '' === $trackingNumber ? null : $trackingNumber;
        $this->trackingUrl = $trackingUrl;
        $this->items = $items;
        $this->shippedAt = $shippedAt;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getOrder(): Order
    {
        return $this->order;
    }

    public function getCarrier(): Carrier
    {
        return $this->carrier;
    }

    public function getTrackingNumber(): ?string
    {
        return $this->trackingNumber;
    }

    public function getTrackingUrl(): ?string
    {
        return $this->trackingUrl;
    }

    /**
     * @return list<array{orderItemId: string, sku: string, name: string, quantity: int}>
     */
    public function getItems(): array
    {
        return $this->items;
    }

    public function getShippedAt(): \DateTimeImmutable
    {
        return $this->shippedAt;
    }
}
