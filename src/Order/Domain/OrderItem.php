<?php

declare(strict_types=1);

namespace App\Order\Domain;

use App\Shared\Domain\Money;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Snapshot of a purchased variant. Never references catalog entities directly so later
 * catalog changes cannot alter past orders or invoices.
 */
#[ORM\Entity]
#[ORM\Table(name: 'order_item')]
class OrderItem
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: Order::class, inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Order $order;

    #[ORM\Column(type: 'uuid', nullable: true)]
    private ?Uuid $productId;

    #[ORM\Column(type: 'uuid', nullable: true)]
    private ?Uuid $variantId;

    #[ORM\Column(length: 64)]
    private string $sku;

    #[ORM\Column(length: 200)]
    private string $productName;

    #[ORM\Column(length: 200, nullable: true)]
    private ?string $variantLabel;

    #[ORM\Column(length: 20)]
    private string $productType;

    #[ORM\Column(type: 'integer')]
    private int $quantity;

    /** Gross unit price in minor units. */
    #[ORM\Column(type: 'integer')]
    private int $unitPrice;

    /** VAT rate in basis points. */
    #[ORM\Column(type: 'integer')]
    private int $taxRate;

    /** Gross line total before order-level discounts. */
    #[ORM\Column(type: 'integer')]
    private int $total;

    /** Share of the order discount allocated to this line (gross). */
    #[ORM\Column(type: 'integer')]
    private int $discount = 0;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $weightGrams;

    #[ORM\Column(type: 'integer')]
    private int $shippedQuantity = 0;

    /** Snapshot: the product is excluded from the right of withdrawal (e.g. hygiene goods). */
    #[ORM\Column(options: ['default' => false])]
    private bool $withdrawalExcluded = false;

    #[ORM\Column(type: 'smallint', options: ['default' => 0])]
    private int $downloadCount = 0;

    public function __construct(
        Order $order,
        ?Uuid $productId,
        ?Uuid $variantId,
        string $sku,
        string $productName,
        ?string $variantLabel,
        string $productType,
        int $quantity,
        Money $unitPrice,
        int $taxRate,
        ?int $weightGrams,
    ) {
        $this->id = Uuid::v7();
        $this->order = $order;
        $this->productId = $productId;
        $this->variantId = $variantId;
        $this->sku = $sku;
        $this->productName = $productName;
        $this->variantLabel = '' === $variantLabel ? null : $variantLabel;
        $this->productType = $productType;
        $this->quantity = $quantity;
        $this->unitPrice = $unitPrice->amount();
        $this->taxRate = $taxRate;
        $this->total = $unitPrice->multipliedBy($quantity)->amount();
        $this->weightGrams = $weightGrams;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getOrder(): Order
    {
        return $this->order;
    }

    public function getProductId(): ?Uuid
    {
        return $this->productId;
    }

    public function getVariantId(): ?Uuid
    {
        return $this->variantId;
    }

    public function getSku(): string
    {
        return $this->sku;
    }

    public function getProductName(): string
    {
        return $this->productName;
    }

    public function getVariantLabel(): ?string
    {
        return $this->variantLabel;
    }

    public function getName(): string
    {
        return $this->productName.(null !== $this->variantLabel ? ' – '.$this->variantLabel : '');
    }

    public function getProductType(): string
    {
        return $this->productType;
    }

    public function getDownloadCount(): int
    {
        return $this->downloadCount;
    }

    public function recordDownload(): void
    {
        ++$this->downloadCount;
    }

    public function isDigital(): bool
    {
        return 'physical' !== $this->productType;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function getUnitPrice(): Money
    {
        return Money::ofMinor($this->unitPrice, $this->order->getCurrency());
    }

    public function getTaxRate(): int
    {
        return $this->taxRate;
    }

    public function getTotal(): Money
    {
        return Money::ofMinor($this->total, $this->order->getCurrency());
    }

    public function getDiscount(): Money
    {
        return Money::ofMinor($this->discount, $this->order->getCurrency());
    }

    public function allocateDiscount(Money $discount): void
    {
        $this->discount = $discount->amount();
    }

    /**
     * Gross total after the allocated discount.
     */
    public function getDiscountedTotal(): Money
    {
        return Money::ofMinor($this->total - $this->discount, $this->order->getCurrency());
    }

    public function getWeightGrams(): ?int
    {
        return $this->weightGrams;
    }

    public function isWithdrawalExcluded(): bool
    {
        return $this->withdrawalExcluded;
    }

    public function markWithdrawalExcluded(): void
    {
        $this->withdrawalExcluded = true;
    }

    public function getShippedQuantity(): int
    {
        return $this->shippedQuantity;
    }

    public function getOpenQuantity(): int
    {
        return $this->isDigital() ? 0 : $this->quantity - $this->shippedQuantity;
    }

    public function ship(int $quantity): void
    {
        if ($quantity < 1 || $quantity > $this->getOpenQuantity()) {
            throw new \DomainException(\sprintf('Cannot ship %d of %s.', $quantity, $this->sku));
        }
        $this->shippedQuantity += $quantity;
    }
}
