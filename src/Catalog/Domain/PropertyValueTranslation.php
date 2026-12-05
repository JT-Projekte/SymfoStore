<?php

declare(strict_types=1);

namespace App\Catalog\Domain;

use App\Shared\Domain\Translation\AbstractTranslation;
use App\Shared\Domain\Translation\Translatable;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'property_value_translation')]
#[ORM\UniqueConstraint(name: 'uniq_property_value_translation_locale', columns: ['property_value_id', 'locale'])]
class PropertyValueTranslation extends AbstractTranslation
{
    #[ORM\ManyToOne(targetEntity: PropertyValue::class, inversedBy: 'translations')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private PropertyValue $propertyValue;

    public function __construct(
        string $locale = 'de',
        #[ORM\Column(length: 100)]
        #[Assert\NotBlank]
        private string $value = '',
    ) {
        parent::__construct($locale);
    }

    /**
     * @param Translatable<*> $translatable
     */
    public function setTranslatable(Translatable $translatable): void
    {
        \assert($translatable instanceof PropertyValue);
        $this->propertyValue = $translatable;
    }

    public function getPropertyValue(): PropertyValue
    {
        return $this->propertyValue;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function setValue(string $value): void
    {
        $this->value = $value;
    }
}
