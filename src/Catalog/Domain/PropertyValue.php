<?php

declare(strict_types=1);

namespace App\Catalog\Domain;

use App\Shared\Domain\Translation\Translatable;
use App\Shared\Domain\Translation\TranslatableTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @implements Translatable<PropertyValueTranslation>
 */
#[ORM\Entity]
#[ORM\Table(name: 'property_value')]
class PropertyValue implements Translatable, \Stringable
{
    /** @use TranslatableTrait<PropertyValueTranslation> */
    use TranslatableTrait;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 7, nullable: true)]
    #[Assert\CssColor(formats: Assert\CssColor::HEX_LONG)]
    private ?string $colorHex = null;

    #[ORM\Column(type: 'integer')]
    private int $position = 0;

    /** @var Collection<string, PropertyValueTranslation> */
    #[ORM\OneToMany(targetEntity: PropertyValueTranslation::class, mappedBy: 'propertyValue', cascade: ['persist', 'remove'], orphanRemoval: true, indexBy: 'locale')]
    private Collection $translations;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: Property::class, inversedBy: 'values')]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Property $property,
    ) {
        $this->id = Uuid::v7();
        $this->translations = new ArrayCollection();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getProperty(): Property
    {
        return $this->property;
    }

    public function setProperty(Property $property): void
    {
        $this->property = $property;
    }

    public function getColorHex(): ?string
    {
        return $this->colorHex;
    }

    public function setColorHex(?string $colorHex): void
    {
        $this->colorHex = $colorHex;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): void
    {
        $this->position = $position;
    }

    public function getValue(string $locale = 'de'): string
    {
        return $this->translation($locale)?->getValue() ?? '';
    }

    public function __toString(): string
    {
        return $this->property->getName().': '.$this->getValue();
    }
}
