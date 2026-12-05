<?php

declare(strict_types=1);

namespace App\Seo\Infrastructure;

use App\Catalog\Domain\CategoryTranslation;
use App\Catalog\Domain\ProductTranslation;
use App\Seo\Domain\SlugHistory;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Events;
use Psr\Clock\ClockInterface;

/**
 * Remembers old product/category slugs so that their URLs answer with a 301 (no broken links).
 */
#[AsDoctrineListener(event: Events::onFlush)]
final readonly class SlugChangeRecorder
{
    public function __construct(private ClockInterface $clock)
    {
    }

    public function onFlush(OnFlushEventArgs $args): void
    {
        $em = $args->getObjectManager();
        $uow = $em->getUnitOfWork();
        $metadata = $em->getClassMetadata(SlugHistory::class);

        foreach ($uow->getScheduledEntityUpdates() as $entity) {
            if ($entity instanceof ProductTranslation) {
                [$type, $entityId] = [SlugHistory::PRODUCT, $entity->getProduct()->getId()];
            } elseif ($entity instanceof CategoryTranslation) {
                [$type, $entityId] = [SlugHistory::CATEGORY, $entity->getCategory()->getId()];
            } else {
                continue;
            }
            $locale = $entity->getLocale();
            $change = $uow->getEntityChangeSet($entity)['slug'] ?? null;
            if (null === $change || !\is_string($change[0]) || '' === $change[0] || $change[0] === $change[1]) {
                continue;
            }
            $exists = $em->getRepository(SlugHistory::class)->findOneBy(['type' => $type, 'locale' => $locale, 'slug' => $change[0]]);
            if (null !== $exists) {
                continue;
            }
            $history = new SlugHistory($type, $locale, $change[0], $entityId, $this->clock->now());
            $em->persist($history);
            $uow->computeChangeSet($metadata, $history);
        }
    }
}
