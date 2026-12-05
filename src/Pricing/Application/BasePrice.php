<?php

declare(strict_types=1);

namespace App\Pricing\Application;

use App\Catalog\Domain\BaseUnit;
use App\Shared\Domain\Money;

/**
 * Base price ("Grundpreis") per 1 kg / l / m / m² (§ 4 PAngV).
 */
final readonly class BasePrice
{
    public function __construct(
        public Money $price,
        public BaseUnit $unit,
        public int $contentMilli,
    ) {
    }

    public static function calculate(Money $price, BaseUnit $unit, int $contentMilli): self
    {
        if ($contentMilli <= 0) {
            throw new \InvalidArgumentException('Content must be positive.');
        }

        return new self($price->multipliedByRatio(1000, $contentMilli), $unit, $contentMilli);
    }

    /**
     * Content as human readable decimal, e.g. "0.5" (kg) or "0.75" (l).
     */
    public function contentLabel(): string
    {
        $whole = intdiv($this->contentMilli, 1000);
        $fraction = rtrim(str_pad((string) ($this->contentMilli % 1000), 3, '0', \STR_PAD_LEFT), '0');

        return '' === $fraction ? (string) $whole : $whole.','.$fraction;
    }
}
