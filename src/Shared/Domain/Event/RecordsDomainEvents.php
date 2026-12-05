<?php

declare(strict_types=1);

namespace App\Shared\Domain\Event;

interface RecordsDomainEvents
{
    /**
     * Returns and clears the events recorded since the last call.
     *
     * @return list<DomainEvent>
     */
    public function releaseEvents(): array;
}
