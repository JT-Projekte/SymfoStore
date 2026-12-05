<?php

declare(strict_types=1);

namespace App\Shared\Domain\Translation;

use Doctrine\Common\Collections\Collection;

/**
 * Requires a "translations" collection indexed by locale on the using class.
 *
 * @template T of AbstractTranslation
 */
trait TranslatableTrait
{
    /**
     * @return Collection<string, T>
     */
    public function getTranslations(): Collection
    {
        return $this->translations;
    }

    /**
     * @param T $translation
     */
    public function addTranslation(AbstractTranslation $translation): void
    {
        foreach ($this->translations as $key => $existing) {
            if ($existing->getLocale() === $translation->getLocale() && $existing !== $translation) {
                $this->translations->remove($key);
            }
        }
        $translation->setTranslatable($this);
        $this->translations->set($translation->getLocale(), $translation);
    }

    /**
     * @param T $translation
     */
    public function removeTranslation(AbstractTranslation $translation): void
    {
        $this->translations->removeElement($translation);
    }

    /**
     * Translation for the locale, falling back to the given fallback locale and finally to any translation.
     *
     * @return T|null
     */
    public function translation(string $locale, string $fallbackLocale = 'de'): ?AbstractTranslation
    {
        foreach ([$locale, $fallbackLocale] as $candidate) {
            foreach ($this->translations as $translation) {
                if ($translation->getLocale() === $candidate) {
                    return $translation;
                }
            }
        }

        $first = $this->translations->first();

        return false === $first ? null : $first;
    }

    public function hasTranslation(string $locale): bool
    {
        foreach ($this->translations as $translation) {
            if ($translation->getLocale() === $locale) {
                return true;
            }
        }

        return false;
    }
}
