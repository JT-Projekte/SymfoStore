<?php

declare(strict_types=1);

namespace App\Inventory\Domain;

final class InsufficientStock extends \DomainException
{
    public function __construct(
        public readonly string $sku,
        public readonly int $requested,
        public readonly int $available,
    ) {
        parent::__construct(\sprintf('Insufficient stock for %s: requested %d, available %d.', $sku, $requested, $available));
    }
}
