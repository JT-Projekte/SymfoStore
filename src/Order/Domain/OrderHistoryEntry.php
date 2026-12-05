<?php

declare(strict_types=1);

namespace App\Order\Domain;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Timeline entry of an order (state changes, payments, shipments, mails, notes).
 * The message is a translation key rendered with $parameters.
 */
#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: 'order_history')]
class OrderHistoryEntry
{
    public const string TYPE_STATE = 'state';
    public const string TYPE_PAYMENT = 'payment';
    public const string TYPE_SHIPMENT = 'shipment';
    public const string TYPE_DOCUMENT = 'document';
    public const string TYPE_MAIL = 'mail';
    public const string TYPE_NOTE = 'note';

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    /**
     * @param array<string, scalar|null> $parameters
     */
    public function __construct(
        #[ORM\ManyToOne(targetEntity: Order::class, inversedBy: 'history')]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Order $order,
        #[ORM\Column(length: 20)]
        private string $type,
        #[ORM\Column(length: 255)]
        private string $message,
        #[ORM\Column(type: 'json')]
        private array $parameters,
        #[ORM\Column(length: 180)]
        private string $author,
        #[ORM\Column]
        private bool $internal,
        #[ORM\Column(type: 'datetime_immutable')]
        private \DateTimeImmutable $createdAt,
    ) {
        $this->id = Uuid::v7();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getOrder(): Order
    {
        return $this->order;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    /**
     * @return array<string, scalar|null>
     */
    public function getParameters(): array
    {
        return $this->parameters;
    }

    public function getAuthor(): string
    {
        return $this->author;
    }

    public function isInternal(): bool
    {
        return $this->internal;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
