<?php

declare(strict_types=1);

namespace App\Shared\Domain\Translation;

use Doctrine\ORM\Mapping as ORM;

/**
 * Base class of translation entities (ProductTranslation, CategoryTranslation, …).
 * One row per translatable entity and locale – never one column per language.
 */
#[ORM\MappedSuperclass]
abstract class AbstractTranslation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    protected ?int $id = null;

    public function __construct(
        #[ORM\Column(length: 5)]
        protected string $locale,
    ) {
    }

    public function getId(): ?int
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

    /**
     * @param Translatable<*> $translatable
     */
    abstract public function setTranslatable(Translatable $translatable): void;
}
