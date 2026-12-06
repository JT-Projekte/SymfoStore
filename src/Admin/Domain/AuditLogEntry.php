<?php

declare(strict_types=1);

namespace App\Admin\Domain;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Who changed what in the back office (append-only). No IP addresses are stored.
 */
#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: 'admin_audit_log')]
#[ORM\Index(name: 'idx_audit_entity', columns: ['entity_type', 'entity_id'])]
#[ORM\Index(name: 'idx_audit_occurred', columns: ['occurred_at'])]
class AuditLogEntry
{
    public const string CREATE = 'create';
    public const string UPDATE = 'update';
    public const string DELETE = 'delete';

    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    private Uuid $id;

    /**
     * @param array<string, array{0: mixed, 1: mixed}> $changes field => [old, new]
     */
    public function __construct(
        #[ORM\Column(length: 180)]
        private string $actor,
        #[ORM\Column(length: 10)]
        private string $action,
        #[ORM\Column(length: 80)]
        private string $entityType,
        #[ORM\Column(length: 64)]
        private string $entityId,
        #[ORM\Column(length: 255)]
        private string $label,
        #[ORM\Column(type: 'json')]
        private array $changes,
        #[ORM\Column(type: 'datetime_immutable')]
        private \DateTimeImmutable $occurredAt,
    ) {
        $this->id = Uuid::v7();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getActor(): string
    {
        return $this->actor;
    }

    public function getAction(): string
    {
        return $this->action;
    }

    public function getEntityType(): string
    {
        return $this->entityType;
    }

    public function getEntityId(): string
    {
        return $this->entityId;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    /**
     * @return array<string, array{0: mixed, 1: mixed}>
     */
    public function getChanges(): array
    {
        return $this->changes;
    }

    public function getChangesJson(): string
    {
        return json_encode($this->changes, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR);
    }

    public function getOccurredAt(): \DateTimeImmutable
    {
        return $this->occurredAt;
    }
}
