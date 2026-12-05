<?php

declare(strict_types=1);

namespace App\Shipping\Domain;

use App\Shared\Domain\Translation\AbstractTranslation;
use App\Shared\Domain\Translation\Translatable;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'shipping_method_translation')]
#[ORM\UniqueConstraint(name: 'uniq_shipping_method_translation_locale', columns: ['method_id', 'locale'])]
class ShippingMethodTranslation extends AbstractTranslation
{
    #[ORM\ManyToOne(targetEntity: ShippingMethod::class, inversedBy: 'translations')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ShippingMethod $method;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    private string $name = '';

    /** E.g. "Lieferzeit 1–3 Werktage". */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $description = null;

    public function __construct(string $locale = 'de', string $name = '', ?string $description = null)
    {
        parent::__construct($locale);
        $this->name = $name;
        $this->description = $description;
    }

    /**
     * @param Translatable<*> $translatable
     */
    public function setTranslatable(Translatable $translatable): void
    {
        \assert($translatable instanceof ShippingMethod);
        $this->method = $translatable;
    }

    public function getMethod(): ShippingMethod
    {
        return $this->method;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }
}
