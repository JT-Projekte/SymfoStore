<?php

declare(strict_types=1);

namespace App\Pricing\Domain;

use App\Catalog\Domain\ProductVariant;
use App\Shared\Domain\Money;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Append-only log of default price changes. Required for the "lowest price of the
 * last 30 days" that must accompany every price reduction (§ 11 PAngV).
 */
#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: 'price_history')]
#[ORM\Index(name: 'idx_price_history_variant_valid', columns: ['variant_id', 'valid_from'])]
class PriceHistory
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: ProductVariant::class)]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private ProductVariant $variant,
        #[ORM\Embedded(class: Money::class, columnPrefix: 'price_')]
        private Money $amount,
        #[ORM\Column(type: 'datetime_immutable')]
        private \DateTimeImmutable $validFrom,
    ) {
        $this->id = Uuid::v7();
    }

    public function getVariant(): ProductVariant
    {
        return $this->variant;
    }

    public function getAmount(): Money
    {
        return $this->amount;
    }

    public function getValidFrom(): \DateTimeImmutable
    {
        return $this->validFrom;
    }
}
