<?php

declare(strict_types=1);

namespace App\Content\Domain;

use App\Shared\Domain\Timestampable;
use App\Shared\Domain\TimestampableTrait;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Merchant's own wording for any text of the shop or its e-mails (translation key per
 * language), e.g. "email.order.confirmation.subject". Takes precedence over the catalogue.
 */
#[ORM\Entity]
#[ORM\Table(name: 'translation_override')]
#[ORM\UniqueConstraint(name: 'uniq_translation_override', columns: ['locale', 'translation_key'])]
#[UniqueEntity(fields: ['locale', 'translationKey'])]
class TranslationOverride implements Timestampable
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    private Uuid $id;

    #[ORM\Column(length: 5)]
    #[Assert\NotBlank]
    private string $locale = 'de';

    #[ORM\Column(length: 190)]
    #[Assert\NotBlank]
    #[Assert\Regex('/^[a-z0-9_.]+$/')]
    private string $translationKey = '';

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank]
    private string $message = '';

    public function __construct()
    {
        $this->id = Uuid::v7();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function setLocale(string $locale): void
    {
        $this->locale = $locale;
    }

    public function getTranslationKey(): string
    {
        return $this->translationKey;
    }

    public function setTranslationKey(string $translationKey): void
    {
        $this->translationKey = trim($translationKey);
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function setMessage(?string $message): void
    {
        $this->message = (string) $message;
    }
}
