<?php

declare(strict_types=1);

namespace App\Shared\Domain\Translation;

use Doctrine\Common\Collections\Collection;

/**
 * @template T of AbstractTranslation
 */
interface Translatable
{
    /**
     * @return Collection<string, T>
     */
    public function getTranslations(): Collection;
}
