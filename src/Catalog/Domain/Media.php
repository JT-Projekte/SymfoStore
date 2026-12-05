<?php

declare(strict_types=1);

namespace App\Catalog\Domain;

use App\Catalog\Domain\Event\MediaUploaded;
use App\Shared\Domain\Event\RecordsDomainEvents;
use App\Shared\Domain\Event\RecordsDomainEventsTrait;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * An uploaded file in the public media storage (Flysystem "media.storage").
 * Responsive WebP variants are generated asynchronously after upload.
 */
#[ORM\Entity]
#[ORM\Table(name: 'media')]
class Media implements RecordsDomainEvents, \Stringable
{
    use RecordsDomainEventsTrait;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $alt = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    public function __construct(
        /** Path inside the media storage, e.g. "2026/12/0193a…-shirt.jpg". */
        #[ORM\Column(length: 255, unique: true)]
        private string $path,
        #[ORM\Column(length: 255)]
        private string $originalFilename,
        #[ORM\Column(length: 100)]
        private string $mimeType,
        #[ORM\Column(type: 'integer')]
        private int $size,
        #[ORM\Column(type: 'integer', nullable: true)]
        private ?int $width,
        #[ORM\Column(type: 'integer', nullable: true)]
        private ?int $height,
    ) {
        $this->id = Uuid::v7();
        $this->createdAt = new \DateTimeImmutable();
        $this->recordEvent(new MediaUploaded($this->id->toRfc4122(), $this->path, $this->mimeType));
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getOriginalFilename(): string
    {
        return $this->originalFilename;
    }

    public function getMimeType(): string
    {
        return $this->mimeType;
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mimeType, 'image/');
    }

    public function getSize(): int
    {
        return $this->size;
    }

    public function getWidth(): ?int
    {
        return $this->width;
    }

    public function getHeight(): ?int
    {
        return $this->height;
    }

    public function getAlt(): ?string
    {
        return $this->alt;
    }

    public function setAlt(?string $alt): void
    {
        $this->alt = $alt;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function __toString(): string
    {
        return $this->originalFilename;
    }
}
