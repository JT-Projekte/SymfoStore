<?php

declare(strict_types=1);

namespace App\Pricing\Domain;

use App\Catalog\Domain\ProductVariant;
use App\Customer\Domain\CustomerGroup;
use App\Shared\Domain\Money;
use App\Shared\Domain\Timestampable;
use App\Shared\Domain\TimestampableTrait;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Price of a variant. Amounts are gross (incl. VAT of the shop country) in minor units.
 * customerGroup = null and minQuantity = 1 is the default (list) price; others are
 * group or tier prices.
 */
#[ORM\Entity]
#[ORM\Table(name: 'price')]
#[ORM\UniqueConstraint(name: 'uniq_price_variant_group_qty', columns: ['variant_id', 'customer_group_id', 'min_quantity'])]
class Price implements Timestampable
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(type: 'integer')]
    private int $minQuantity;

    #[ORM\Embedded(class: Money::class, columnPrefix: 'price_')]
    private Money $amount;

    /** "Statt"-Preis (strike-through) in minor units of the same currency. */
    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $compareAtAmount = null;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: ProductVariant::class)]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private ProductVariant $variant,
        Money $amount,
        #[ORM\ManyToOne(targetEntity: CustomerGroup::class)]
        #[ORM\JoinColumn(onDelete: 'CASCADE')]
        private ?CustomerGroup $customerGroup = null,
        int $minQuantity = 1,
    ) {
        if ($minQuantity < 1) {
            throw new \InvalidArgumentException('Minimum quantity must be at least 1.');
        }
        if ($amount->isNegative()) {
            throw new \InvalidArgumentException('Price must not be negative.');
        }
        $this->id = Uuid::v7();
        $this->amount = $amount;
        $this->minQuantity = $minQuantity;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getVariant(): ProductVariant
    {
        return $this->variant;
    }

    public function getCustomerGroup(): ?CustomerGroup
    {
        return $this->customerGroup;
    }

    public function getMinQuantity(): int
    {
        return $this->minQuantity;
    }

    public function isDefault(): bool
    {
        return !$this->customerGroup instanceof CustomerGroup && 1 === $this->minQuantity;
    }

    public function getAmount(): Money
    {
        return $this->amount;
    }

    public function changeAmount(Money $amount): void
    {
        if ($amount->isNegative()) {
            throw new \InvalidArgumentException('Price must not be negative.');
        }
        $this->amount = $amount;
    }

    public function getCompareAtAmount(): ?Money
    {
        return null === $this->compareAtAmount ? null : Money::ofMinor($this->compareAtAmount, $this->amount->currency());
    }

    public function setCompareAtAmount(?Money $compareAt): void
    {
        if ($compareAt instanceof Money && $compareAt->currency() !== $this->amount->currency()) {
            throw new \InvalidArgumentException('Compare-at price must use the price currency.');
        }
        $this->compareAtAmount = $compareAt?->amount();
    }

    /**
     * A compare-at price is only shown when it is higher than the actual price.
     */
    public function hasDiscount(): bool
    {
        return null !== $this->compareAtAmount && $this->compareAtAmount > $this->amount->amount();
    }
}
