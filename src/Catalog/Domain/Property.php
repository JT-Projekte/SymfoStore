<?php

declare(strict_types=1);

namespace App\Catalog\Domain;

use App\Shared\Domain\Translation\Translatable;
use App\Shared\Domain\Translation\TranslatableTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A product attribute such as "Farbe", "Größe" or "Material".
 * Variant options (size, colour) are properties with $variantOption = true.
 *
 * @implements Translatable<PropertyTranslation>
 */
#[ORM\Entity]
#[ORM\Table(name: 'property')]
#[UniqueEntity(fields: ['code'])]
class Property implements Translatable, \Stringable
{
    /** @use TranslatableTrait<PropertyTranslation> */
    use TranslatableTrait;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column]
    private bool $filterable = true;

    #[ORM\Column]
    private bool $variantOption = false;

    #[ORM\Column(type: 'integer')]
    private int $position = 0;

    /** @var Collection<string, PropertyTranslation> */
    #[ORM\OneToMany(targetEntity: PropertyTranslation::class, mappedBy: 'property', cascade: ['persist', 'remove'], orphanRemoval: true, indexBy: 'locale')]
    private Collection $translations;

    /** @var Collection<int, PropertyValue> */
    #[ORM\OneToMany(targetEntity: PropertyValue::class, mappedBy: 'property', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => 'ASC'])]
    private Collection $values;

    public function __construct(
        #[ORM\Column(length: 60, unique: true)]
        #[Assert\NotBlank]
        #[Assert\Regex('/^[a-z0-9_]+$/')]
        private string $code,
        #[ORM\Column(length: 10, enumType: PropertyType::class)]
        private PropertyType $type = PropertyType::Text,
    ) {
        $this->id = Uuid::v7();
        $this->translations = new ArrayCollection();
        $this->values = new ArrayCollection();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function setCode(string $code): void
    {
        $this->code = $code;
    }

    public function getType(): PropertyType
    {
        return $this->type;
    }

    public function setType(PropertyType $type): void
    {
        $this->type = $type;
    }

    public function isFilterable(): bool
    {
        return $this->filterable;
    }

    public function setFilterable(bool $filterable): void
    {
        $this->filterable = $filterable;
    }

    public function isVariantOption(): bool
    {
        return $this->variantOption;
    }

    public function setVariantOption(bool $variantOption): void
    {
        $this->variantOption = $variantOption;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): void
    {
        $this->position = $position;
    }

    /**
     * @return Collection<int, PropertyValue>
     */
    public function getValues(): Collection
    {
        return $this->values;
    }

    public function addValue(PropertyValue $value): void
    {
        if (!$this->values->contains($value)) {
            $value->setProperty($this);
            $this->values->add($value);
        }
    }

    public function removeValue(PropertyValue $value): void
    {
        $this->values->removeElement($value);
    }

    public function getName(string $locale = 'de'): string
    {
        return $this->translation($locale)?->getName() ?? $this->code;
    }

    public function __toString(): string
    {
        return $this->getName();
    }
}
