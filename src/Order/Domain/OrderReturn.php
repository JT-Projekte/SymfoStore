<?php

declare(strict_types=1);

namespace App\Order\Domain;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * A withdrawal declaration (§ 355 BGB) or a return request. The declaration is accepted and
 * confirmed immediately; the merchant evaluates it afterwards (period, exclusions).
 */
#[ORM\Entity]
#[ORM\Table(name: 'order_return')]
#[ORM\Index(name: 'idx_order_return_state', columns: ['state'])]
class OrderReturn
{
    public const string TYPE_WITHDRAWAL = 'withdrawal';
    public const string TYPE_RETURN = 'return';
    public const string STATE_REQUESTED = 'requested';
    public const string STATE_ACCEPTED = 'accepted';
    public const string STATE_RECEIVED = 'received';
    public const string STATE_REJECTED = 'rejected';
    public const string STATE_CLOSED = 'closed';

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 20)]
    private string $state = self::STATE_REQUESTED;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $merchantNote = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    /**
     * @param list<array{orderItemId: string, sku: string, name: string, quantity: int}> $items
     */
    public function __construct(
        #[ORM\ManyToOne(targetEntity: Order::class)]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Order $order,
        #[ORM\Column(length: 20)]
        private string $type,
        #[ORM\Column(type: 'json')]
        private array $items,
        #[ORM\Column(type: 'text', nullable: true)]
        private ?string $reason,
        /** "account" or "guest" – how the declaration was submitted. */
        #[ORM\Column(length: 20)]
        private string $channel,
        #[ORM\Column(type: 'datetime_immutable')]
        private \DateTimeImmutable $requestedAt,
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

    public function getOrderNumber(): string
    {
        return $this->order->getNumber();
    }

    public function getEmail(): string
    {
        return $this->order->getEmail();
    }

    public function getType(): string
    {
        return $this->type;
    }

    /**
     * @return list<array{orderItemId: string, sku: string, name: string, quantity: int}>
     */
    public function getItems(): array
    {
        return $this->items;
    }

    public function getReason(): ?string
    {
        return $this->reason;
    }

    public function getChannel(): string
    {
        return $this->channel;
    }

    public function getRequestedAt(): \DateTimeImmutable
    {
        return $this->requestedAt;
    }

    public function getState(): string
    {
        return $this->state;
    }

    public function changeState(string $state, \DateTimeImmutable $at, ?string $note = null): void
    {
        if (!\in_array($state, [self::STATE_REQUESTED, self::STATE_ACCEPTED, self::STATE_RECEIVED, self::STATE_REJECTED, self::STATE_CLOSED], true)) {
            throw new \InvalidArgumentException('Unknown return state.');
        }
        $this->state = $state;
        $this->updatedAt = $at;
        if (null !== $note && '' !== trim($note)) {
            $this->merchantNote = trim($note);
        }
    }

    public function getMerchantNote(): ?string
    {
        return $this->merchantNote;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }
}
