<?php

declare(strict_types=1);

namespace App\Integration\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Link;
use ApiPlatform\Metadata\Post;
use App\Integration\Api\State\OrderShipmentProcessor;
use App\Shipping\Domain\Carrier;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Report a shipment from the warehouse: records it with tracking number and informs the
 * customer. Without "items" all open items are shipped.
 */
#[ApiResource(
    shortName: 'OrderShipment',
    operations: [
        new Post(
            uriTemplate: '/orders/{number}/shipments',
            uriVariables: ['number' => new Link(fromClass: OrderResource::class)],
            security: "is_granted('ROLE_API_WRITE')",
            read: false,
            processor: OrderShipmentProcessor::class,
        ),
    ],
)]
final class OrderShipment
{
    #[ApiProperty(writable: false, identifier: true)]
    public ?string $id = null;

    #[Assert\NotBlank]
    #[Assert\Choice(callback: [self::class, 'carriers'])]
    public string $carrier = 'dhl';

    #[Assert\Length(max: 100)]
    public ?string $trackingNumber = null;

    /** @var array<string, int> SKU => quantity; empty = all open items */
    public array $items = [];

    #[ApiProperty(writable: false)]
    public ?string $shippedAt = null;

    /**
     * @return list<string>
     */
    public static function carriers(): array
    {
        return array_map(static fn (Carrier $c): string => $c->value, Carrier::cases());
    }
}
