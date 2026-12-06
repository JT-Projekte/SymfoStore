<?php

declare(strict_types=1);

namespace App\Integration\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use App\Integration\Api\State\ProductProvider;

/**
 * Catalog read access (PIM/ERP/marketplace sync).
 */
#[ApiResource(
    shortName: 'Product',
    operations: [
        new GetCollection(uriTemplate: '/products', provider: ProductProvider::class),
        new Get(uriTemplate: '/products/{id}', provider: ProductProvider::class),
    ],
    security: "is_granted('ROLE_API_READ')",
)]
final class ProductResource
{
    #[ApiProperty(identifier: true)]
    public string $id = '';

    public string $type = '';

    public bool $active = true;

    /** @var array<string, string> name per language */
    public array $names = [];

    /** @var array<string, string> URL slug per language */
    public array $slugs = [];

    public ?string $manufacturer = null;

    public ?string $mainCategory = null;

    /** @var list<array{id: string, sku: string, ean: ?string, active: bool, price: ?int, compareAtPrice: ?int, currency: string, stock: ?int}> */
    public array $variants = [];

    public string $updatedAt = '';
}
