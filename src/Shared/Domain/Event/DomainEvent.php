<?php

declare(strict_types=1);

namespace App\Shared\Domain\Event;

/**
 * Marker for domain events. Domain events are dispatched through the Symfony
 * event dispatcher after the Doctrine transaction that recorded them was flushed,
 * so listeners always see committed state.
 */
interface DomainEvent
{
    public function eventId(): string;

    public function occurredAt(): \DateTimeImmutable;
}
