<?php

declare(strict_types=1);

namespace App\Catalog\Domain;

enum ProductType: string
{
    case Physical = 'physical';
    case Digital = 'digital';
    case Service = 'service';

    public function requiresShipping(): bool
    {
        return self::Physical === $this;
    }

    public function label(): string
    {
        return 'product.type.'.$this->value;
    }
}
