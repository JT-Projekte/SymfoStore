<?php

declare(strict_types=1);

namespace App\Catalog\Domain;

use App\Shared\Domain\Timestampable;
use App\Shared\Domain\TimestampableTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * The purchasable unit. Every product has at least one variant (a "simple" product has exactly one
 * variant without option values). Prices live in the Pricing module, stock in the Inventory module.
 */
#[ORM\Entity]
#[ORM\Table(name: 'product_variant')]
#[UniqueEntity(fields: ['sku'])]
class ProductVariant implements Timestampable, \Stringable
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 14, nullable: true)]
    #[Assert\Regex('/^\d{8}(\d{4,6})?$/', message: 'ean.invalid')]
    private ?string $ean = null;

    /** @var Collection<int, PropertyValue> */
    #[ORM\ManyToMany(targetEntity: PropertyValue::class)]
    #[ORM\JoinTable(name: 'product_variant_option')]
    private Collection $optionValues;

    #[ORM\Column(type: 'integer', nullable: true)]
    #[Assert\PositiveOrZero]
    private ?int $weightGrams = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    #[Assert\PositiveOrZero]
    private ?int $lengthMm = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    #[Assert\PositiveOrZero]
    private ?int $widthMm = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    #[Assert\PositiveOrZero]
    private ?int $heightMm = null;

    #[ORM\Column(type: 'integer')]
    private int $position = 0;

    #[ORM\Column]
    private bool $active = true;

    /** Variant-specific image (e.g. the red shirt); falls back to the product cover. */
    #[ORM\ManyToOne(targetEntity: Media::class)]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Media $image = null;

    /** Unit of the base price (PAngV); null = no base price required. */
    #[ORM\Column(length: 5, nullable: true, enumType: BaseUnit::class)]
    private ?BaseUnit $baseUnit = null;

    /** Content in thousandths of the base unit, e.g. 500 g = 500 (of 1 kg), 0.75 l = 750. */
    #[ORM\Column(type: 'integer', nullable: true)]
    #[Assert\Positive]
    private ?int $contentMilli = null;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: Product::class, inversedBy: 'variants')]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Product $product,
        #[ORM\Column(length: 64, unique: true)]
        #[Assert\NotBlank]
        #[Assert\Length(max: 64)]
        #[Assert\Regex('/^[A-Za-z0-9._\/-]+$/')]
        private string $sku,
    ) {
        $this->id = Uuid::v7();
        $this->optionValues = new ArrayCollection();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getProduct(): Product
    {
        return $this->product;
    }

    public function setProduct(Product $product): void
    {
        $this->product = $product;
    }

    public function getSku(): string
    {
        return $this->sku;
    }

    public function setSku(string $sku): void
    {
        $this->sku = $sku;
    }

    public function getEan(): ?string
    {
        return $this->ean;
    }

    public function setEan(?string $ean): void
    {
        $this->ean = $ean;
    }

    /**
     * @return Collection<int, PropertyValue>
     */
    public function getOptionValues(): Collection
    {
        return $this->optionValues;
    }

    public function addOptionValue(PropertyValue $value): void
    {
        if (!$this->optionValues->contains($value)) {
            $this->optionValues->add($value);
        }
    }

    public function removeOptionValue(PropertyValue $value): void
    {
        $this->optionValues->removeElement($value);
    }

    /**
     * @return list<string> property value ids, sorted – used to match a selection to a variant
     */
    public function optionKey(): array
    {
        $ids = array_map(static fn (PropertyValue $v): string => $v->getId()->toRfc4122(), $this->optionValues->toArray());
        sort($ids);

        return $ids;
    }

    public function getOptionLabel(string $locale = 'de'): string
    {
        $parts = [];
        foreach ($this->optionValues as $value) {
            $parts[] = $value->getValue($locale);
        }

        return implode(' / ', $parts);
    }

    public function getWeightGrams(): ?int
    {
        return $this->weightGrams;
    }

    public function setWeightGrams(?int $weightGrams): void
    {
        $this->weightGrams = $weightGrams;
    }

    public function getLengthMm(): ?int
    {
        return $this->lengthMm;
    }

    public function setLengthMm(?int $lengthMm): void
    {
        $this->lengthMm = $lengthMm;
    }

    public function getWidthMm(): ?int
    {
        return $this->widthMm;
    }

    public function setWidthMm(?int $widthMm): void
    {
        $this->widthMm = $widthMm;
    }

    public function getHeightMm(): ?int
    {
        return $this->heightMm;
    }

    public function setHeightMm(?int $heightMm): void
    {
        $this->heightMm = $heightMm;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): void
    {
        $this->position = $position;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): void
    {
        $this->active = $active;
    }

    public function getImage(): ?Media
    {
        return $this->image;
    }

    public function setImage(?Media $image): void
    {
        $this->image = $image;
    }

    public function getBaseUnit(): ?BaseUnit
    {
        return $this->baseUnit;
    }

    public function setBaseUnit(?BaseUnit $baseUnit): void
    {
        $this->baseUnit = $baseUnit;
    }

    public function getContentMilli(): ?int
    {
        return $this->contentMilli;
    }

    public function setContentMilli(?int $contentMilli): void
    {
        $this->contentMilli = $contentMilli;
    }

    public function hasBasePrice(): bool
    {
        return $this->baseUnit instanceof BaseUnit && null !== $this->contentMilli && $this->contentMilli > 0;
    }

    public function getDisplayImage(): ?Media
    {
        return $this->image ?? $this->product->getCoverImage();
    }

    public function getName(string $locale = 'de'): string
    {
        $label = $this->getOptionLabel($locale);

        return $this->product->getName($locale).('' !== $label ? ' – '.$label : '');
    }

    public function __toString(): string
    {
        return $this->sku.' '.$this->getName();
    }
}
