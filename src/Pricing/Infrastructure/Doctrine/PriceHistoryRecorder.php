<?php

declare(strict_types=1);

namespace App\Pricing\Infrastructure\Doctrine;

use App\Pricing\Domain\Price;
use App\Pricing\Domain\PriceHistory;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Events;
use Psr\Clock\ClockInterface;

/**
 * Appends a PriceHistory row whenever a default price is created or its amount changes,
 * in the same transaction as the price change.
 */
#[AsDoctrineListener(event: Events::onFlush)]
final readonly class PriceHistoryRecorder
{
    public function __construct(private ClockInterface $clock)
    {
    }

    public function onFlush(OnFlushEventArgs $args): void
    {
        $em = $args->getObjectManager();
        $uow = $em->getUnitOfWork();
        $metadata = $em->getClassMetadata(PriceHistory::class);

        foreach ([...$uow->getScheduledEntityInsertions(), ...$uow->getScheduledEntityUpdates()] as $entity) {
            if (!$entity instanceof Price || !$entity->isDefault()) {
                continue;
            }
            $isInsert = $uow->isScheduledForInsert($entity);
            $changeSet = $uow->getEntityChangeSet($entity);
            if (!$isInsert && !isset($changeSet['amount.amount']) && !isset($changeSet['amount.currency'])) {
                continue;
            }

            $history = new PriceHistory($entity->getVariant(), $entity->getAmount(), $this->clock->now());
            $em->persist($history);
            $uow->computeChangeSet($metadata, $history);
        }
    }
}
