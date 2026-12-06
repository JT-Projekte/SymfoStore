<?php

declare(strict_types=1);

namespace App\Integration\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Put;
use App\Integration\Api\State\VariantStockProcessor;
use App\Integration\Api\State\VariantStockProvider;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Stock of a variant by SKU – e.g. synchronised from an ERP or warehouse system.
 * PUT sets the physical stock (on hand); reservations of open orders are kept.
 */
#[ApiResource(
    shortName: 'VariantStock',
    operations: [
        new Get(uriTemplate: '/variants/{sku}/stock', provider: VariantStockProvider::class),
        new Put(uriTemplate: '/variants/{sku}/stock', security: "is_granted('ROLE_API_WRITE')", provider: VariantStockProvider::class, processor: VariantStockProcessor::class),
    ],
    security: "is_granted('ROLE_API_READ')",
)]
final class VariantStock
{
    #[ApiProperty(writable: false, identifier: true)]
    public string $sku = '';

    #[Assert\NotNull]
    #[Assert\PositiveOrZero]
    public ?int $onHand = null;

    /** Available for sale (on hand minus reservations); null = not tracked. */
    #[ApiProperty(writable: false)]
    public ?int $available = null;
}
