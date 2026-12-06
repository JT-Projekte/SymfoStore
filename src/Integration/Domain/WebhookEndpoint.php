<?php

declare(strict_types=1);

namespace App\Integration\Domain;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Outgoing webhook: shop events are POSTed as JSON, signed with HMAC-SHA256.
 */
#[ORM\Entity]
#[ORM\Table(name: 'webhook_endpoint')]
class WebhookEndpoint implements \Stringable
{
    public const array EVENTS = ['order.placed', 'order.paid', 'order.shipped', 'order.completed', 'order.cancelled', 'order.refunded', 'order.return_requested'];

    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    private Uuid $id;

    #[ORM\Column(length: 500)]
    #[Assert\NotBlank]
    #[Assert\Url(protocols: ['https', 'http'], requireTld: true)]
    private string $url = '';

    /** @var list<string> */
    #[ORM\Column(type: 'json')]
    #[Assert\Count(min: 1)]
    #[Assert\All([new Assert\Choice(choices: self::EVENTS)])]
    private array $events = [];

    #[ORM\Column(length: 64)]
    private string $secret;

    #[ORM\Column]
    private bool $active = true;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $lastDeliveryAt = null;

    #[ORM\Column(type: 'smallint', nullable: true)]
    private ?int $lastStatus = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $lastError = null;

    public function __construct()
    {
        $this->id = Uuid::v7();
        $this->secret = bin2hex(random_bytes(32));
        $this->createdAt = new \DateTimeImmutable();
    }

    public function subscribesTo(string $event): bool
    {
        return $this->active && \in_array($event, $this->events, true);
    }

    public function recordDelivery(\DateTimeImmutable $at, ?int $status, ?string $error): void
    {
        $this->lastDeliveryAt = $at;
        $this->lastStatus = $status;
        $this->lastError = null === $error ? null : mb_substr($error, 0, 255);
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    public function setUrl(string $url): void
    {
        $this->url = trim($url);
    }

    /**
     * @return list<string>
     */
    public function getEvents(): array
    {
        return $this->events;
    }

    /**
     * @param list<string> $events
     */
    public function setEvents(array $events): void
    {
        $this->events = array_values($events);
    }

    public function getSecret(): string
    {
        return $this->secret;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): void
    {
        $this->active = $active;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getLastDeliveryAt(): ?\DateTimeImmutable
    {
        return $this->lastDeliveryAt;
    }

    public function getLastStatus(): ?int
    {
        return $this->lastStatus;
    }

    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    public function __toString(): string
    {
        return $this->url;
    }
}
