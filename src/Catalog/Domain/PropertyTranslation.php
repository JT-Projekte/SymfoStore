<?php

declare(strict_types=1);

namespace App\Catalog\Domain;

use App\Shared\Domain\Translation\AbstractTranslation;
use App\Shared\Domain\Translation\Translatable;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'property_translation')]
#[ORM\UniqueConstraint(name: 'uniq_property_translation_locale', columns: ['property_id', 'locale'])]
class PropertyTranslation extends AbstractTranslation
{
    #[ORM\ManyToOne(targetEntity: Property::class, inversedBy: 'translations')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Property $property;

    public function __construct(
        string $locale = 'de',
        #[ORM\Column(length: 100)]
        #[Assert\NotBlank]
        private string $name = '',
    ) {
        parent::__construct($locale);
    }

    /**
     * @param Translatable<*> $translatable
     */
    public function setTranslatable(Translatable $translatable): void
    {
        \assert($translatable instanceof Property);
        $this->property = $translatable;
    }

    public function getProperty(): Property
    {
        return $this->property;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }
}
