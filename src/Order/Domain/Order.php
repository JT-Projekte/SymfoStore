<?php

declare(strict_types=1);

namespace App\Order\Domain;

use App\Customer\Domain\Customer;
use App\Shared\Domain\Event\DomainEvent;
use App\Shared\Domain\Event\RecordsDomainEvents;
use App\Shared\Domain\Event\RecordsDomainEventsTrait;
use App\Shared\Domain\Money;
use App\Shared\Domain\Timestampable;
use App\Shared\Domain\TimestampableTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * A placed order. All customer, address, product and price data are snapshots.
 * State changes go exclusively through the Symfony Workflow component
 * (OrderWorkflow) – the setters below are only used by the marking store.
 */
#[ORM\Entity]
#[ORM\Table(name: 'shop_order')]
#[ORM\Index(name: 'idx_order_state', columns: ['state', 'payment_state', 'shipping_state'])]
#[ORM\Index(name: 'idx_order_placed', columns: ['placed_at'])]
#[ORM\Index(name: 'idx_order_email', columns: ['email'])]
class Order implements Timestampable, RecordsDomainEvents
{
    use TimestampableTrait;
    use RecordsDomainEventsTrait;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 32, unique: true)]
    private string $number;

    #[ORM\Column(length: 20)]
    private string $state = 'new';

    #[ORM\Column(length: 20)]
    private string $paymentState = 'open';

    #[ORM\Column(length: 20)]
    private string $shippingState = 'pending';

    #[ORM\Column(length: 3)]
    private string $currency;

    #[ORM\Column(length: 5)]
    private string $locale;

    #[ORM\ManyToOne(targetEntity: Customer::class)]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Customer $customer;

    #[ORM\Column(length: 180)]
    private string $email;

    /** @var array<string, string|null> */
    #[ORM\Column(type: 'json')]
    private array $billingAddress;

    /** @var array<string, string|null> */
    #[ORM\Column(type: 'json')]
    private array $shippingAddress;

    /** @var Collection<int, OrderItem> */
    #[ORM\OneToMany(targetEntity: OrderItem::class, mappedBy: 'order', cascade: ['persist'], orphanRemoval: false)]
    private Collection $items;

    #[ORM\Column(type: 'integer')]
    private int $subtotal = 0;

    #[ORM\Column(type: 'integer')]
    private int $discountTotal = 0;

    #[ORM\Column(length: 40, nullable: true)]
    private ?string $couponCode = null;

    #[ORM\Column(type: 'integer')]
    private int $shippingTotal = 0;

    #[ORM\Column(type: 'integer')]
    private int $total = 0;

    #[ORM\Column(type: 'integer')]
    private int $taxTotal = 0;

    /** @var array<int|string, array{gross: int, tax: int}> per tax rate in basis points */
    #[ORM\Column(type: 'json')]
    private array $taxBreakdown = [];

    #[ORM\Column(length: 50)]
    private string $shippingMethodCode;

    #[ORM\Column(length: 120)]
    private string $shippingMethodName;

    #[ORM\Column(length: 50)]
    private string $paymentMethodCode;

    #[ORM\Column(length: 120)]
    private string $paymentMethodName;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $customerNote = null;

    /** @var list<string> e.g. ["terms:de:3", "withdrawal:de:1", "privacy:de:2"] */
    #[ORM\Column(type: 'json')]
    private array $acceptedLegalTexts = [];

    /** Consent to start digital delivery before the withdrawal period ends (§ 356 (5) BGB). */
    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $digitalContentConsentAt = null;

    #[ORM\Column]
    private bool $smallBusiness = false;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $placedAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $paidAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $cancelledAt = null;

    #[ORM\Column(type: 'integer')]
    private int $refundedTotal = 0;

    /** Random token for guest access (thank-you page, withdrawal). */
    #[ORM\Column(length: 64, unique: true)]
    private string $accessToken;

    /** @var Collection<int, OrderHistoryEntry> */
    #[ORM\OneToMany(targetEntity: OrderHistoryEntry::class, mappedBy: 'order', cascade: ['persist'])]
    #[ORM\OrderBy(['createdAt' => 'ASC'])]
    private Collection $history;

    /**
     * @param list<string> $acceptedLegalTexts
     */
    public function __construct(
        string $number,
        string $currency,
        string $locale,
        string $email,
        ?Customer $customer,
        AddressSnapshot $billingAddress,
        AddressSnapshot $shippingAddress,
        string $shippingMethodCode,
        string $shippingMethodName,
        string $paymentMethodCode,
        string $paymentMethodName,
        array $acceptedLegalTexts,
        bool $smallBusiness,
        \DateTimeImmutable $placedAt,
    ) {
        $this->id = Uuid::v7();
        $this->number = $number;
        $this->currency = $currency;
        $this->locale = $locale;
        $this->email = mb_strtolower($email);
        $this->customer = $customer;
        $this->billingAddress = $billingAddress->toArray();
        $this->shippingAddress = $shippingAddress->toArray();
        $this->shippingMethodCode = $shippingMethodCode;
        $this->shippingMethodName = $shippingMethodName;
        $this->paymentMethodCode = $paymentMethodCode;
        $this->paymentMethodName = $paymentMethodName;
        $this->acceptedLegalTexts = $acceptedLegalTexts;
        $this->smallBusiness = $smallBusiness;
        $this->placedAt = $placedAt;
        $this->accessToken = bin2hex(random_bytes(24));
        $this->items = new ArrayCollection();
        $this->history = new ArrayCollection();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getNumber(): string
    {
        return $this->number;
    }

    // --- workflow marking stores (only the Workflow component writes these) ---

    public function getState(): string
    {
        return $this->state;
    }

    public function setState(string $state): void
    {
        $this->state = $state;
    }

    public function getPaymentState(): string
    {
        return $this->paymentState;
    }

    /**
     * Mirrors the state of the payment (set by PaymentStateSynchronizer).
     */
    public function setPaymentState(string $paymentState): void
    {
        $this->paymentState = $paymentState;
    }

    public function getShippingState(): string
    {
        return $this->shippingState;
    }

    public function setShippingState(string $shippingState): void
    {
        $this->shippingState = $shippingState;
    }

    public function getStateEnum(): OrderState
    {
        return OrderState::from($this->state);
    }

    public function getPaymentStateEnum(): PaymentState
    {
        return PaymentState::from($this->paymentState);
    }

    public function getShippingStateEnum(): ShippingState
    {
        return ShippingState::from($this->shippingState);
    }

    public function isCancelled(): bool
    {
        return OrderState::Cancelled->value === $this->state;
    }

    public function isPaid(): bool
    {
        return \in_array($this->paymentState, [PaymentState::Paid->value, PaymentState::PartiallyRefunded->value, PaymentState::Refunded->value], true);
    }

    // --- data ---

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function getCustomer(): ?Customer
    {
        return $this->customer;
    }

    /**
     * GDPR erasure keeps the order (retention duty) but detaches it from the account.
     */
    public function detachCustomer(): void
    {
        $this->customer = null;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getBillingAddress(): AddressSnapshot
    {
        return AddressSnapshot::fromArray($this->billingAddress);
    }

    public function getShippingAddress(): AddressSnapshot
    {
        return AddressSnapshot::fromArray($this->shippingAddress);
    }

    /**
     * @return Collection<int, OrderItem>
     */
    public function getItems(): Collection
    {
        return $this->items;
    }

    public function addItem(OrderItem $item): void
    {
        $this->items->add($item);
    }

    public function findItem(string $itemId): ?OrderItem
    {
        foreach ($this->items as $item) {
            if ($item->getId()->toRfc4122() === $itemId) {
                return $item;
            }
        }

        return null;
    }

    public function requiresShipping(): bool
    {
        foreach ($this->items as $item) {
            if (!$item->isDigital()) {
                return true;
            }
        }

        return false;
    }

    public function hasDigitalItems(): bool
    {
        foreach ($this->items as $item) {
            if ($item->isDigital()) {
                return true;
            }
        }

        return false;
    }

    public function isFullyShipped(): bool
    {
        foreach ($this->items as $item) {
            if ($item->getOpenQuantity() > 0) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<int, Money> $grossPerRate taxable gross amount per rate (basis points)
     * @param array<int, Money> $taxes        tax per rate (basis points)
     */
    public function setTotals(Money $subtotal, Money $discount, ?string $couponCode, Money $shipping, Money $total, array $grossPerRate, array $taxes): void
    {
        $this->subtotal = $subtotal->amount();
        $this->discountTotal = $discount->amount();
        $this->couponCode = $couponCode;
        $this->shippingTotal = $shipping->amount();
        $this->total = $total->amount();
        $this->taxBreakdown = [];
        $taxTotal = 0;
        foreach ($grossPerRate as $rate => $gross) {
            $tax = isset($taxes[$rate]) ? $taxes[$rate]->amount() : 0;
            $this->taxBreakdown[(string) $rate] = ['gross' => $gross->amount(), 'tax' => $tax];
            $taxTotal += $tax;
        }
        $this->taxTotal = $taxTotal;
    }

    public function getSubtotal(): Money
    {
        return Money::ofMinor($this->subtotal, $this->currency);
    }

    public function getDiscountTotal(): Money
    {
        return Money::ofMinor($this->discountTotal, $this->currency);
    }

    public function getCouponCode(): ?string
    {
        return $this->couponCode;
    }

    public function getShippingTotal(): Money
    {
        return Money::ofMinor($this->shippingTotal, $this->currency);
    }

    public function getTotal(): Money
    {
        return Money::ofMinor($this->total, $this->currency);
    }

    public function getTaxTotal(): Money
    {
        return Money::ofMinor($this->taxTotal, $this->currency);
    }

    public function getNetTotal(): Money
    {
        return Money::ofMinor($this->total - $this->taxTotal, $this->currency);
    }

    /**
     * @return array<int, array{gross: Money, net: Money, tax: Money}> per rate (basis points)
     */
    public function getTaxBreakdown(): array
    {
        $result = [];
        foreach ($this->taxBreakdown as $rate => $row) {
            $result[(int) $rate] = [
                'gross' => Money::ofMinor($row['gross'], $this->currency),
                'net' => Money::ofMinor($row['gross'] - $row['tax'], $this->currency),
                'tax' => Money::ofMinor($row['tax'], $this->currency),
            ];
        }

        return $result;
    }

    public function getShippingMethodCode(): string
    {
        return $this->shippingMethodCode;
    }

    public function getShippingMethodName(): string
    {
        return $this->shippingMethodName;
    }

    public function getPaymentMethodCode(): string
    {
        return $this->paymentMethodCode;
    }

    public function getPaymentMethodName(): string
    {
        return $this->paymentMethodName;
    }

    public function getCustomerNote(): ?string
    {
        return $this->customerNote;
    }

    public function setCustomerNote(?string $customerNote): void
    {
        $this->customerNote = null === $customerNote || '' === trim($customerNote) ? null : mb_substr(trim($customerNote), 0, 2000);
    }

    /**
     * @return list<string>
     */
    public function getAcceptedLegalTexts(): array
    {
        return $this->acceptedLegalTexts;
    }

    public function getDigitalContentConsentAt(): ?\DateTimeImmutable
    {
        return $this->digitalContentConsentAt;
    }

    public function recordDigitalContentConsent(\DateTimeImmutable $at): void
    {
        $this->digitalContentConsentAt = $at;
    }

    public function isSmallBusiness(): bool
    {
        return $this->smallBusiness;
    }

    public function getPlacedAt(): \DateTimeImmutable
    {
        return $this->placedAt;
    }

    public function getPaidAt(): ?\DateTimeImmutable
    {
        return $this->paidAt;
    }

    public function markPaidAt(\DateTimeImmutable $at): void
    {
        $this->paidAt ??= $at;
    }

    public function getCancelledAt(): ?\DateTimeImmutable
    {
        return $this->cancelledAt;
    }

    public function markCancelledAt(\DateTimeImmutable $at): void
    {
        $this->cancelledAt = $at;
    }

    public function getRefundedTotal(): Money
    {
        return Money::ofMinor($this->refundedTotal, $this->currency);
    }

    public function addRefund(Money $amount): void
    {
        if ($amount->isNegative() || $this->refundedTotal + $amount->amount() > $this->total) {
            throw new \DomainException('Refund exceeds the order total.');
        }
        $this->refundedTotal += $amount->amount();
    }

    public function getRefundableAmount(): Money
    {
        return Money::ofMinor($this->total - $this->refundedTotal, $this->currency);
    }

    public function getAccessToken(): string
    {
        return $this->accessToken;
    }

    /**
     * @return Collection<int, OrderHistoryEntry>
     */
    public function getHistory(): Collection
    {
        return $this->history;
    }

    /**
     * @param array<string, scalar|null> $parameters
     */
    public function log(string $type, string $message, \DateTimeImmutable $at, ?string $author = null, array $parameters = [], bool $internal = false): OrderHistoryEntry
    {
        $entry = new OrderHistoryEntry($this, $type, $message, $parameters, $author ?? 'system', $internal, $at);
        $this->history->add($entry);

        return $entry;
    }

    /**
     * Records a domain event on behalf of the workflow / application services.
     */
    public function record(DomainEvent $event): void
    {
        $this->recordEvent($event);
    }
}
