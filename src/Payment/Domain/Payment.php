<?php

declare(strict_types=1);

namespace App\Payment\Domain;

use App\Order\Domain\Order;
use App\Shared\Domain\Money;
use App\Shared\Domain\Timestampable;
use App\Shared\Domain\TimestampableTrait;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * A payment attempt for an order. Its state is driven by the "payment" state machine;
 * gateway notifications (webhooks) are authoritative, never the customer's return URL.
 */
#[ORM\Entity]
#[ORM\Table(name: 'payment')]
#[ORM\Index(name: 'idx_payment_external', columns: ['gateway', 'external_id'])]
class Payment implements Timestampable
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 20)]
    private string $state = 'open';

    #[ORM\Column(type: 'integer')]
    private int $amount;

    #[ORM\Column(type: 'integer')]
    private int $refundedAmount = 0;

    #[ORM\Column(length: 3)]
    private string $currency;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $externalId = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $externalCaptureId = null;

    /** @var array<string, scalar|null> gateway specific details (no card data – ever) */
    #[ORM\Column(type: 'json')]
    private array $details = [];

    public function __construct(
        #[ORM\ManyToOne(targetEntity: Order::class)]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Order $order,
        #[ORM\Column(length: 50)]
        private string $methodCode,
        #[ORM\Column(length: 30)]
        private string $gateway,
        Money $amount,
    ) {
        $this->id = Uuid::v7();
        $this->amount = $amount->amount();
        $this->currency = $amount->currency();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getOrder(): Order
    {
        return $this->order;
    }

    public function getMethodCode(): string
    {
        return $this->methodCode;
    }

    public function getGateway(): string
    {
        return $this->gateway;
    }

    public function getState(): string
    {
        return $this->state;
    }

    /**
     * Marking store of the "payment" workflow – do not call directly.
     */
    public function setState(string $state): void
    {
        $this->state = $state;
    }

    public function getAmount(): Money
    {
        return Money::ofMinor($this->amount, $this->currency);
    }

    public function getRefundedAmount(): Money
    {
        return Money::ofMinor($this->refundedAmount, $this->currency);
    }

    public function getRefundableAmount(): Money
    {
        return Money::ofMinor($this->amount - $this->refundedAmount, $this->currency);
    }

    public function registerRefund(Money $amount): void
    {
        if ($amount->amount() > $this->amount - $this->refundedAmount) {
            throw new \DomainException('Refund exceeds the captured amount.');
        }
        $this->refundedAmount += $amount->amount();
    }

    public function isFullyRefunded(): bool
    {
        return $this->refundedAmount >= $this->amount;
    }

    public function getExternalId(): ?string
    {
        return $this->externalId;
    }

    public function setExternalId(?string $externalId): void
    {
        $this->externalId = $externalId;
    }

    public function getExternalCaptureId(): ?string
    {
        return $this->externalCaptureId;
    }

    public function setExternalCaptureId(?string $externalCaptureId): void
    {
        $this->externalCaptureId = $externalCaptureId;
    }

    /**
     * @return array<string, scalar|null>
     */
    public function getDetails(): array
    {
        return $this->details;
    }

    public function setDetail(string $key, string|int|bool|null $value): void
    {
        $this->details[$key] = $value;
    }
}
