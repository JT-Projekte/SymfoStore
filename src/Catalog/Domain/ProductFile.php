<?php

declare(strict_types=1);

namespace App\Catalog\Domain;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Downloadable file of a digital product, stored in the private storage (outside the web root).
 */
#[ORM\Entity]
#[ORM\Table(name: 'product_file')]
class ProductFile implements \Stringable
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: Product::class)]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Product $product,
        /** Path inside "private.storage". */
        #[ORM\Column(length: 255)]
        private string $path,
        #[ORM\Column(length: 255)]
        private string $filename,
        #[ORM\Column(type: 'integer')]
        private int $size,
        #[ORM\Column(length: 100)]
        private string $mimeType,
    ) {
        $this->id = Uuid::v7();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getProduct(): Product
    {
        return $this->product;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getFilename(): string
    {
        return $this->filename;
    }

    public function getSize(): int
    {
        return $this->size;
    }

    public function getMimeType(): string
    {
        return $this->mimeType;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function __toString(): string
    {
        return $this->filename;
    }
}
