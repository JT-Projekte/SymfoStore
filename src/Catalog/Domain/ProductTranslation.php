<?php

declare(strict_types=1);

namespace App\Catalog\Domain;

use App\Shared\Domain\Translation\AbstractTranslation;
use App\Shared\Domain\Translation\Translatable;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'product_translation')]
#[ORM\UniqueConstraint(name: 'uniq_product_translation_locale', columns: ['product_id', 'locale'])]
#[ORM\UniqueConstraint(name: 'uniq_product_translation_slug', columns: ['locale', 'slug'])]
#[ORM\Index(name: 'ft_product_translation_search', columns: ['name', 'short_description', 'description'], flags: ['fulltext'])]
#[UniqueEntity(fields: ['locale', 'slug'], errorPath: 'slug')]
class ProductTranslation extends AbstractTranslation
{
    #[ORM\ManyToOne(targetEntity: Product::class, inversedBy: 'translations')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Product $product;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $shortDescription = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 160, nullable: true)]
    #[Assert\Length(max: 160)]
    private ?string $metaTitle = null;

    #[ORM\Column(length: 320, nullable: true)]
    #[Assert\Length(max: 320)]
    private ?string $metaDescription = null;

    public function __construct(
        string $locale = 'de',
        #[ORM\Column(length: 200)]
        #[Assert\NotBlank]
        #[Assert\Length(max: 200)]
        private string $name = '',
        #[ORM\Column(length: 220)]
        #[Assert\Regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', message: 'slug.invalid')]
        #[Assert\Length(max: 220)]
        private string $slug = '',
    ) {
        parent::__construct($locale);
    }

    /**
     * @param Translatable<*> $translatable
     */
    public function setTranslatable(Translatable $translatable): void
    {
        \assert($translatable instanceof Product);
        $this->product = $translatable;
    }

    public function getProduct(): Product
    {
        return $this->product;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(?string $slug): void
    {
        $this->slug = (string) $slug;
    }

    public function getShortDescription(): ?string
    {
        return $this->shortDescription;
    }

    public function setShortDescription(?string $shortDescription): void
    {
        $this->shortDescription = $shortDescription;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function getMetaTitle(): ?string
    {
        return $this->metaTitle;
    }

    public function setMetaTitle(?string $metaTitle): void
    {
        $this->metaTitle = $metaTitle;
    }

    public function getMetaDescription(): ?string
    {
        return $this->metaDescription;
    }

    public function setMetaDescription(?string $metaDescription): void
    {
        $this->metaDescription = $metaDescription;
    }
}
