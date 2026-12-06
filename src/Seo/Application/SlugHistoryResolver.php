<?php

declare(strict_types=1);

namespace App\Seo\Application;

use App\Seo\Domain\SlugHistory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Public API of the Seo module: which entity used to have this slug?
 */
final readonly class SlugHistoryResolver
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function resolve(string $type, string $locale, string $slug): ?Uuid
    {
        $entry = $this->em->getRepository(SlugHistory::class)->findOneBy(['type' => $type, 'locale' => $locale, 'slug' => $slug])
            ?? $this->em->getRepository(SlugHistory::class)->findOneBy(['type' => $type, 'slug' => $slug]);

        return $entry?->getEntityId();
    }
}
