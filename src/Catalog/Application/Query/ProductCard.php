<?php

declare(strict_types=1);

namespace App\Catalog\Application\Query;

use App\Shared\Domain\Money;

/**
 * Read model of a product tile in listings.
 */
final readonly class ProductCard
{
    public function __construct(
        public string $id,
        public string $name,
        public string $slug,
        public string $categorySlug,
        public ?string $shortDescription,
        public ?string $imagePath,
        public ?string $imageAlt,
        public ?Money $price,
        public ?Money $compareAtPrice,
        public bool $priceFrom,
        public bool $inStock,
        public ?string $manufacturer,
        public string $type,
        /** Tax rate in basis points (for net price display). */
        public int $taxRate = 0,
        /** Lowest price of the last 30 days (only when a compare-at price is shown). */
        public ?Money $lowestPrice = null,
        /** Created within the last 30 days ("Neu" badge). */
        public bool $isNew = false,
    ) {
    }
}
