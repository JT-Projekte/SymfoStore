<?php

declare(strict_types=1);

namespace App\Content\Application;

use App\Content\Domain\LegalText;
use App\Content\Domain\LegalTextType;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;

/**
 * Public API of the Content module for legal texts.
 */
final readonly class LegalTextProvider
{
    public function __construct(
        private EntityManagerInterface $em,
        private ClockInterface $clock,
    ) {
    }

    /**
     * Latest published version for the locale, falling back to German.
     */
    public function current(LegalTextType $type, string $locale): ?LegalText
    {
        foreach (array_unique([$locale, 'de']) as $candidate) {
            $text = $this->em->createQueryBuilder()
                ->select('t')
                ->from(LegalText::class, 't')
                ->where('t.type = :type')
                ->andWhere('t.locale = :locale')
                ->andWhere('t.publishedAt <= :now')
                ->setParameter('type', $type)
                ->setParameter('locale', $candidate)
                ->setParameter('now', $this->clock->now())
                ->orderBy('t.version', 'DESC')
                ->setMaxResults(1)
                ->getQuery()
                ->getOneOrNullResult();
            if ($text instanceof LegalText) {
                return $text;
            }
        }

        return null;
    }

    /**
     * Publishes a new version (versions are never edited in place).
     */
    public function publish(LegalTextType $type, string $locale, string $title, string $content, ?string $author = null): LegalText
    {
        $latest = (int) $this->em->createQueryBuilder()
            ->select('MAX(t.version)')
            ->from(LegalText::class, 't')
            ->where('t.type = :type')
            ->andWhere('t.locale = :locale')
            ->setParameter('type', $type)
            ->setParameter('locale', $locale)
            ->getQuery()
            ->getSingleScalarResult();

        $text = new LegalText($type, $locale, $latest + 1, $title, $content, $this->clock->now(), $author);
        $this->em->persist($text);

        return $text;
    }

    /**
     * @return list<string> references of the texts accepted at checkout, e.g. ["terms:de:2", …]
     */
    public function checkoutReferences(string $locale): array
    {
        $references = [];
        foreach (LegalTextType::acceptedAtCheckout() as $type) {
            $text = $this->current($type, $locale);
            if ($text instanceof LegalText) {
                $references[] = $text->reference();
            }
        }

        return $references;
    }
}
