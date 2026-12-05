<?php

declare(strict_types=1);

namespace App\Payment\Domain;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Raw, verified gateway notification. The unique (gateway, external_event_id) pair makes
 * webhook handling idempotent: a redelivered event is detected and ignored.
 */
#[ORM\Entity]
#[ORM\Table(name: 'payment_webhook_event')]
#[ORM\UniqueConstraint(name: 'uniq_webhook_event', columns: ['gateway', 'external_event_id'])]
class PaymentWebhookEvent
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $processedAt = null;

    public function __construct(
        #[ORM\Column(length: 30)]
        private string $gateway,
        #[ORM\Column(length: 255)]
        private string $externalEventId,
        #[ORM\Column(length: 100)]
        private string $type,
        #[ORM\Column(type: 'text')]
        private string $payload,
        #[ORM\Column(type: 'datetime_immutable')]
        private \DateTimeImmutable $receivedAt,
    ) {
        $this->id = Uuid::v7();
    }

    public function getGateway(): string
    {
        return $this->gateway;
    }

    public function getExternalEventId(): string
    {
        return $this->externalEventId;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getPayload(): string
    {
        return $this->payload;
    }

    public function getReceivedAt(): \DateTimeImmutable
    {
        return $this->receivedAt;
    }

    public function markProcessed(\DateTimeImmutable $at): void
    {
        $this->processedAt = $at;
    }

    public function getProcessedAt(): ?\DateTimeImmutable
    {
        return $this->processedAt;
    }
}
