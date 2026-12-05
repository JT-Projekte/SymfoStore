<?php

declare(strict_types=1);

namespace App\Catalog\Domain;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Ordered media gallery entry of a product. Position 0 is the cover image.
 */
#[ORM\Entity]
#[ORM\Table(name: 'product_media')]
class ProductMedia implements \Stringable
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: Product::class, inversedBy: 'media')]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Product $product,
        #[ORM\ManyToOne(targetEntity: Media::class)]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Media $media,
        #[ORM\Column(type: 'integer')]
        private int $position = 0,
    ) {
        $this->id = Uuid::v7();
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

    public function getMedia(): Media
    {
        return $this->media;
    }

    public function setMedia(Media $media): void
    {
        $this->media = $media;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): void
    {
        $this->position = $position;
    }

    public function __toString(): string
    {
        return $this->media->getOriginalFilename();
    }
}
