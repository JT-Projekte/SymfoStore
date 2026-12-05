<?php

declare(strict_types=1);

namespace App\Inventory\Domain\Event;

use App\Shared\Domain\Event\AbstractDomainEvent;

final class StockLow extends AbstractDomainEvent
{
    public function __construct(
        public readonly string $variantId,
        public readonly string $sku,
        public readonly int $available,
    ) {
        parent::__construct();
    }
}
