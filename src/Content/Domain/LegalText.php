<?php

declare(strict_types=1);

namespace App\Content\Domain;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Immutable, versioned legal text. Editing creates a new version, so every order can
 * reference exactly the version the customer accepted.
 */
#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: 'legal_text')]
#[ORM\UniqueConstraint(name: 'uniq_legal_text_version', columns: ['type', 'locale', 'version'])]
class LegalText
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 30, enumType: LegalTextType::class)]
    private LegalTextType $type;

    #[ORM\Column(length: 5)]
    private string $locale;

    #[ORM\Column(type: 'integer')]
    private int $version;

    #[ORM\Column(length: 160)]
    #[Assert\NotBlank]
    private string $title;

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank]
    private string $content;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $publishedAt;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $createdBy;

    public function __construct(LegalTextType $type, string $locale, int $version, string $title, string $content, \DateTimeImmutable $publishedAt, ?string $createdBy = null)
    {
        $this->id = Uuid::v7();
        $this->type = $type;
        $this->locale = $locale;
        $this->version = $version;
        $this->title = $title;
        $this->content = $content;
        $this->publishedAt = $publishedAt;
        $this->createdBy = $createdBy;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getType(): LegalTextType
    {
        return $this->type;
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function getVersion(): int
    {
        return $this->version;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getContent(): string
    {
        return $this->content;
    }

    public function getPublishedAt(): \DateTimeImmutable
    {
        return $this->publishedAt;
    }

    public function getCreatedBy(): ?string
    {
        return $this->createdBy;
    }

    /**
     * Reference stored with orders, e.g. "terms:de:3".
     */
    public function reference(): string
    {
        return \sprintf('%s:%s:%d', $this->type->value, $this->locale, $this->version);
    }
}
