<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Doctrine;

use App\Shared\Domain\Event\DomainEvent;
use App\Shared\Domain\Event\RecordsDomainEvents;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Events;
use Psr\EventDispatcher\EventDispatcherInterface;

/**
 * Publishes domain events recorded by entities after a successful flush.
 *
 * Listeners run inside Doctrine's postFlush and therefore MUST NOT flush the
 * entity manager themselves – they dispatch Messenger messages instead
 * (see docs/decisions/0004-domain-events.md).
 */
#[AsDoctrineListener(event: Events::onFlush)]
#[AsDoctrineListener(event: Events::postFlush)]
final class DomainEventPublisher
{
    /** @var list<RecordsDomainEvents> */
    private array $deletedRecorders = [];

    private bool $publishing = false;

    public function __construct(private readonly EventDispatcherInterface $dispatcher)
    {
    }

    public function onFlush(OnFlushEventArgs $args): void
    {
        foreach ($args->getObjectManager()->getUnitOfWork()->getScheduledEntityDeletions() as $entity) {
            if ($entity instanceof RecordsDomainEvents) {
                $this->deletedRecorders[] = $entity;
            }
        }
    }

    public function postFlush(PostFlushEventArgs $args): void
    {
        if ($this->publishing) {
            return;
        }

        $events = [];
        foreach ($args->getObjectManager()->getUnitOfWork()->getIdentityMap() as $entities) {
            foreach ($entities as $entity) {
                if ($entity instanceof RecordsDomainEvents) {
                    array_push($events, ...$entity->releaseEvents());
                }
            }
        }
        foreach ($this->deletedRecorders as $entity) {
            array_push($events, ...$entity->releaseEvents());
        }
        $this->deletedRecorders = [];

        if ([] === $events) {
            return;
        }

        usort($events, static fn (DomainEvent $a, DomainEvent $b): int => $a->occurredAt() <=> $b->occurredAt() ?: strcmp($a->eventId(), $b->eventId()));

        $this->publishing = true;
        try {
            foreach ($events as $event) {
                $this->dispatcher->dispatch($event);
            }
        } finally {
            $this->publishing = false;
        }
    }
}
