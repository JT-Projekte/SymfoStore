<?php

declare(strict_types=1);

namespace App\Integration\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\QueryParameter;
use App\Integration\Api\State\OrderProvider;

/**
 * Orders for fulfilment/ERP export. Filter with ?state=processing or ?placedAfter=2026-12-01.
 */
#[ApiResource(
    shortName: 'Order',
    operations: [
        new GetCollection(
            uriTemplate: '/orders',
            provider: OrderProvider::class,
            parameters: [
                'state' => new QueryParameter(description: 'Order state, e.g. processing'),
                'paymentState' => new QueryParameter(description: 'Payment state, e.g. paid'),
                'placedAfter' => new QueryParameter(description: 'ISO date/time'),
            ],
        ),
        new Get(uriTemplate: '/orders/{number}', provider: OrderProvider::class),
    ],
    security: "is_granted('ROLE_API_READ')",
)]
final class OrderResource
{
    #[ApiProperty(identifier: true)]
    public string $number = '';

    public string $state = '';

    public string $paymentState = '';

    public string $shippingState = '';

    public string $placedAt = '';

    public string $email = '';

    public string $locale = '';

    public string $currency = '';

    public int $subtotal = 0;

    public int $discount = 0;

    public int $shipping = 0;

    public int $total = 0;

    public int $taxTotal = 0;

    public string $shippingMethod = '';

    public string $paymentMethod = '';

    /** @var array<string, string|null> */
    public array $billingAddress = [];

    /** @var array<string, string|null>|null */
    public ?array $shippingAddress = null;

    /** @var list<array<string, mixed>> */
    public array $items = [];

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $resource = new self();
        foreach ($data as $key => $value) {
            if (property_exists($resource, $key)) {
                $resource->{$key} = $value;
            }
        }

        return $resource;
    }
}
