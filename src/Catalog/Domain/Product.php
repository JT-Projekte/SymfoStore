<?php

declare(strict_types=1);

namespace App\Catalog\Domain;

use App\Pricing\Domain\TaxClass;
use App\Shared\Domain\SoftDeletable;
use App\Shared\Domain\SoftDeletableTrait;
use App\Shared\Domain\Timestampable;
use App\Shared\Domain\TimestampableTrait;
use App\Shared\Domain\Translation\Translatable;
use App\Shared\Domain\Translation\TranslatableTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * @implements Translatable<ProductTranslation>
 */
#[ORM\Entity]
#[ORM\Table(name: 'product')]
#[ORM\Index(name: 'idx_product_active', columns: ['active', 'deleted_at'])]
class Product implements Translatable, Timestampable, SoftDeletable, \Stringable
{
    use SoftDeletableTrait;
    use TimestampableTrait;
    /** @use TranslatableTrait<ProductTranslation> */
    use TranslatableTrait;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column]
    private bool $active = true;

    /** Shown on the home page. */
    #[ORM\Column]
    private bool $featured = false;

    /** Excluded from the right of withdrawal (§ 312g (2) BGB, e.g. sealed hygiene goods). */
    #[ORM\Column(options: ['default' => false])]
    private bool $withdrawalExcluded = false;

    #[ORM\ManyToOne(targetEntity: Manufacturer::class)]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Manufacturer $manufacturer = null;

    /** Category used for the canonical URL and breadcrumbs. */
    #[ORM\ManyToOne(targetEntity: Category::class)]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Category $mainCategory = null;

    /** @var Collection<int, Category> */
    #[ORM\ManyToMany(targetEntity: Category::class)]
    #[ORM\JoinTable(name: 'product_category')]
    private Collection $categories;

    /** @var Collection<string, ProductTranslation> */
    #[ORM\OneToMany(targetEntity: ProductTranslation::class, mappedBy: 'product', cascade: ['persist', 'remove'], orphanRemoval: true, indexBy: 'locale')]
    private Collection $translations;

    /** @var Collection<int, ProductVariant> */
    #[ORM\OneToMany(targetEntity: ProductVariant::class, mappedBy: 'product', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => 'ASC'])]
    private Collection $variants;

    /** @var Collection<int, ProductMedia> */
    #[ORM\OneToMany(targetEntity: ProductMedia::class, mappedBy: 'product', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => 'ASC'])]
    private Collection $media;

    /** Filterable attributes of the product as a whole (material, fit, …). */
    /** Delivery time in working days; null = shop default (physical goods only). */
    #[ORM\Column(type: 'smallint', nullable: true)]
    private ?int $deliveryDaysMin = null;

    #[ORM\Column(type: 'smallint', nullable: true)]
    private ?int $deliveryDaysMax = null;

    /** @var Collection<int, Product> Shown as "Passend dazu" on the product page. */
    #[ORM\ManyToMany(targetEntity: self::class)]
    #[ORM\JoinTable(name: 'product_cross_selling')]
    #[ORM\InverseJoinColumn(name: 'related_product_id', onDelete: 'CASCADE')]
    private Collection $crossSelling;

    /** @var Collection<int, PropertyValue> */
    #[ORM\ManyToMany(targetEntity: PropertyValue::class)]
    #[ORM\JoinTable(name: 'product_property_value')]
    private Collection $propertyValues;

    public function __construct(
        #[ORM\Column(length: 20, enumType: ProductType::class)]
        private ProductType $type,
        #[ORM\ManyToOne(targetEntity: TaxClass::class)]
        #[ORM\JoinColumn(nullable: false)]
        private TaxClass $taxClass,
    ) {
        $this->id = Uuid::v7();
        $this->categories = new ArrayCollection();
        $this->translations = new ArrayCollection();
        $this->variants = new ArrayCollection();
        $this->media = new ArrayCollection();
        $this->propertyValues = new ArrayCollection();
        $this->crossSelling = new ArrayCollection();
    }

    public function getDeliveryDaysMin(): ?int
    {
        return $this->deliveryDaysMin;
    }

    public function setDeliveryDaysMin(?int $days): void
    {
        $this->deliveryDaysMin = $days;
    }

    public function getDeliveryDaysMax(): ?int
    {
        return $this->deliveryDaysMax;
    }

    public function setDeliveryDaysMax(?int $days): void
    {
        $this->deliveryDaysMax = $days;
    }

    /**
     * @return Collection<int, Product>
     */
    public function getCrossSelling(): Collection
    {
        return $this->crossSelling;
    }

    public function addCrossSelling(self $product): void
    {
        if ($product !== $this && !$this->crossSelling->contains($product)) {
            $this->crossSelling->add($product);
        }
    }

    public function removeCrossSelling(self $product): void
    {
        $this->crossSelling->removeElement($product);
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getType(): ProductType
    {
        return $this->type;
    }

    public function setType(ProductType $type): void
    {
        $this->type = $type;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): void
    {
        $this->active = $active;
    }

    public function isWithdrawalExcluded(): bool
    {
        return $this->withdrawalExcluded;
    }

    public function setWithdrawalExcluded(bool $withdrawalExcluded): void
    {
        $this->withdrawalExcluded = $withdrawalExcluded;
    }

    public function isFeatured(): bool
    {
        return $this->featured;
    }

    public function setFeatured(bool $featured): void
    {
        $this->featured = $featured;
    }

    public function getTaxClass(): TaxClass
    {
        return $this->taxClass;
    }

    public function setTaxClass(TaxClass $taxClass): void
    {
        $this->taxClass = $taxClass;
    }

    public function getManufacturer(): ?Manufacturer
    {
        return $this->manufacturer;
    }

    public function setManufacturer(?Manufacturer $manufacturer): void
    {
        $this->manufacturer = $manufacturer;
    }

    public function getMainCategory(): ?Category
    {
        return $this->mainCategory ?? ($this->categories->first() ?: null);
    }

    public function setMainCategory(?Category $mainCategory): void
    {
        $this->mainCategory = $mainCategory;
        if ($mainCategory instanceof Category) {
            $this->addCategory($mainCategory);
        }
    }

    /**
     * @return Collection<int, Category>
     */
    public function getCategories(): Collection
    {
        return $this->categories;
    }

    public function addCategory(Category $category): void
    {
        if (!$this->categories->contains($category)) {
            $this->categories->add($category);
        }
    }

    public function removeCategory(Category $category): void
    {
        $this->categories->removeElement($category);
        if ($this->mainCategory === $category) {
            $this->mainCategory = null;
        }
    }

    /**
     * @return Collection<int, ProductVariant>
     */
    public function getVariants(): Collection
    {
        return $this->variants;
    }

    /**
     * @return Collection<int, ProductVariant>
     */
    public function getActiveVariants(): Collection
    {
        return $this->variants->matching(Criteria::create()->where(Criteria::expr()->eq('active', true)));
    }

    public function addVariant(ProductVariant $variant): void
    {
        if (!$this->variants->contains($variant)) {
            $variant->setProduct($this);
            $this->variants->add($variant);
        }
    }

    public function removeVariant(ProductVariant $variant): void
    {
        $this->variants->removeElement($variant);
    }

    public function hasVariantOptions(): bool
    {
        foreach ($this->variants as $variant) {
            if (!$variant->getOptionValues()->isEmpty()) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return Collection<int, ProductMedia>
     */
    public function getMedia(): Collection
    {
        return $this->media;
    }

    public function addMedia(ProductMedia $media): void
    {
        if (!$this->media->contains($media)) {
            $media->setProduct($this);
            $this->media->add($media);
        }
    }

    public function removeMedia(ProductMedia $media): void
    {
        $this->media->removeElement($media);
    }

    /** Alias for the form PropertyAccessor (singular of "media"). */
    public function addMedium(ProductMedia $media): void
    {
        $this->addMedia($media);
    }

    public function removeMedium(ProductMedia $media): void
    {
        $this->removeMedia($media);
    }

    public function attachMedia(Media $media, ?int $position = null): ProductMedia
    {
        $productMedia = new ProductMedia($this, $media, $position ?? $this->media->count());
        $this->media->add($productMedia);

        return $productMedia;
    }

    public function getCoverImage(): ?Media
    {
        $first = $this->media->first();

        return false === $first ? null : $first->getMedia();
    }

    /**
     * @return Collection<int, PropertyValue>
     */
    public function getPropertyValues(): Collection
    {
        return $this->propertyValues;
    }

    public function addPropertyValue(PropertyValue $value): void
    {
        if (!$this->propertyValues->contains($value)) {
            $this->propertyValues->add($value);
        }
    }

    public function removePropertyValue(PropertyValue $value): void
    {
        $this->propertyValues->removeElement($value);
    }

    public function getName(string $locale = 'de'): string
    {
        return $this->translation($locale)?->getName() ?? '';
    }

    public function getSlug(string $locale = 'de'): string
    {
        return $this->translation($locale)?->getSlug() ?? '';
    }

    public function isPurchasable(): bool
    {
        return $this->active && !$this->isDeleted() && !$this->getActiveVariants()->isEmpty();
    }

    public function __toString(): string
    {
        return $this->getName();
    }
}
