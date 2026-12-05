<?php

declare(strict_types=1);

namespace App\Catalog\Application\Query;

use Symfony\Component\Uid\Uuid;

final class ProductListingCriteria
{
    public const array SORTS = ['default', 'price_asc', 'price_desc', 'name', 'newest'];

    /** @var list<string>|null binary category ids (category subtree) */
    public ?array $categoryIds = null;

    public ?string $searchTerm = null;

    /** @var array<string, list<Uuid>> property code => selected value ids (OR within, AND across) */
    public array $propertyFilters = [];

    public ?Uuid $manufacturerId = null;

    public ?int $priceMin = null;

    public ?int $priceMax = null;

    public bool $featuredOnly = false;

    public string $sort = 'default';

    public int $page = 1;

    public int $perPage = 24;

    public function __construct(public readonly string $locale)
    {
    }

    public function hasFilters(): bool
    {
        return [] !== $this->propertyFilters || $this->manufacturerId instanceof Uuid || null !== $this->priceMin || null !== $this->priceMax;
    }

    public function offset(): int
    {
        return ($this->page - 1) * $this->perPage;
    }
}
