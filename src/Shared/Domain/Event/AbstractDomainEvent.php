<?php

declare(strict_types=1);

namespace App\Shared\Domain\Event;

use Symfony\Component\Uid\Uuid;

abstract class AbstractDomainEvent implements DomainEvent
{
    private readonly string $eventId;
    private readonly \DateTimeImmutable $occurredAt;

    public function __construct(?\DateTimeImmutable $occurredAt = null)
    {
        $this->eventId = Uuid::v7()->toRfc4122();
        $this->occurredAt = $occurredAt ?? new \DateTimeImmutable();
    }

    public function eventId(): string
    {
        return $this->eventId;
    }

    public function occurredAt(): \DateTimeImmutable
    {
        return $this->occurredAt;
    }
}
