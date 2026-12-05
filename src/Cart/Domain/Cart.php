<?php

declare(strict_types=1);

namespace App\Cart\Domain;

use App\Catalog\Domain\ProductVariant;
use App\Customer\Domain\Customer;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Shopping cart of a guest (identified by a random token cookie) or a customer.
 * Also holds the checkout draft (addresses, chosen methods) until the order is placed.
 */
#[ORM\Entity]
#[ORM\Table(name: 'cart')]
#[ORM\Index(name: 'idx_cart_activity', columns: ['last_activity_at'])]
class Cart
{
    public const int MAX_QUANTITY_PER_ITEM = 99;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 64, unique: true)]
    private string $token;

    #[ORM\ManyToOne(targetEntity: Customer::class)]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    private ?Customer $customer = null;

    /** @var Collection<int, CartItem> */
    #[ORM\OneToMany(targetEntity: CartItem::class, mappedBy: 'cart', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['addedAt' => 'ASC'])]
    private Collection $items;

    #[ORM\Column(length: 40, nullable: true)]
    private ?string $couponCode = null;

    #[ORM\Column(length: 5)]
    private string $locale;

    // --- checkout draft ---

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $email = null;

    /** @var array<string, string|null>|null */
    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $billingAddress = null;

    /** @var array<string, string|null>|null null = same as billing */
    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $shippingAddress = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $shippingMethodCode = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $paymentMethodCode = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $customerNote = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $lastActivityAt;

    public function __construct(string $token, string $locale, \DateTimeImmutable $now)
    {
        $this->id = Uuid::v7();
        $this->token = $token;
        $this->locale = $locale;
        $this->items = new ArrayCollection();
        $this->createdAt = $now;
        $this->lastActivityAt = $now;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getToken(): string
    {
        return $this->token;
    }

    public function getCustomer(): ?Customer
    {
        return $this->customer;
    }

    public function assignCustomer(?Customer $customer): void
    {
        $this->customer = $customer;
        if ($customer instanceof Customer && null === $this->email) {
            $this->email = $customer->getEmail();
        }
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function setLocale(string $locale): void
    {
        $this->locale = $locale;
    }

    /**
     * @return Collection<int, CartItem>
     */
    public function getItems(): Collection
    {
        return $this->items;
    }

    public function isEmpty(): bool
    {
        return $this->items->isEmpty();
    }

    public function itemCount(): int
    {
        $count = 0;
        foreach ($this->items as $item) {
            $count += $item->getQuantity();
        }

        return $count;
    }

    public function findItem(ProductVariant $variant): ?CartItem
    {
        foreach ($this->items as $item) {
            if ($item->getVariant() === $variant || $item->getVariant()->getId()->equals($variant->getId())) {
                return $item;
            }
        }

        return null;
    }

    public function findItemById(string $itemId): ?CartItem
    {
        foreach ($this->items as $item) {
            if ($item->getId()->toRfc4122() === $itemId) {
                return $item;
            }
        }

        return null;
    }

    public function add(ProductVariant $variant, int $quantity, \DateTimeImmutable $now): CartItem
    {
        if ($quantity < 1) {
            throw new \InvalidArgumentException('Quantity must be positive.');
        }
        $item = $this->findItem($variant);
        if (!$item instanceof CartItem) {
            $item = new CartItem($this, $variant, min($quantity, self::MAX_QUANTITY_PER_ITEM), $now);
            $this->items->add($item);
        } else {
            $item->setQuantity(min($item->getQuantity() + $quantity, self::MAX_QUANTITY_PER_ITEM));
        }
        $this->touch($now);

        return $item;
    }

    public function changeQuantity(CartItem $item, int $quantity, \DateTimeImmutable $now): void
    {
        if ($quantity <= 0) {
            $this->remove($item, $now);

            return;
        }
        $item->setQuantity(min($quantity, self::MAX_QUANTITY_PER_ITEM));
        $this->touch($now);
    }

    public function remove(CartItem $item, \DateTimeImmutable $now): void
    {
        $this->items->removeElement($item);
        $this->touch($now);
    }

    /**
     * Moves the items of another cart (e.g. the guest cart after login) into this one.
     */
    public function mergeFrom(self $other, \DateTimeImmutable $now): void
    {
        foreach ($other->getItems() as $item) {
            $this->add($item->getVariant(), $item->getQuantity(), $now);
        }
        $this->couponCode ??= $other->couponCode;
    }

    public function clear(): void
    {
        $this->items->clear();
        $this->couponCode = null;
    }

    public function getCouponCode(): ?string
    {
        return $this->couponCode;
    }

    public function applyCoupon(?string $code): void
    {
        $this->couponCode = null === $code || '' === trim($code) ? null : mb_strtoupper(trim($code));
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): void
    {
        $this->email = null === $email ? null : mb_strtolower(trim($email));
    }

    /**
     * @return array<string, string|null>|null
     */
    public function getBillingAddress(): ?array
    {
        return $this->billingAddress;
    }

    /**
     * @param array<string, string|null>|null $address
     */
    public function setBillingAddress(?array $address): void
    {
        $this->billingAddress = $address;
    }

    /**
     * @return array<string, string|null>|null
     */
    public function getShippingAddress(): ?array
    {
        return $this->shippingAddress;
    }

    /**
     * @param array<string, string|null>|null $address
     */
    public function setShippingAddress(?array $address): void
    {
        $this->shippingAddress = $address;
    }

    /**
     * @return array<string, string|null>|null
     */
    public function getDeliveryAddress(): ?array
    {
        return $this->shippingAddress ?? $this->billingAddress;
    }

    public function getShippingMethodCode(): ?string
    {
        return $this->shippingMethodCode;
    }

    public function setShippingMethodCode(?string $code): void
    {
        $this->shippingMethodCode = $code;
    }

    public function getPaymentMethodCode(): ?string
    {
        return $this->paymentMethodCode;
    }

    public function setPaymentMethodCode(?string $code): void
    {
        $this->paymentMethodCode = $code;
    }

    public function getCustomerNote(): ?string
    {
        return $this->customerNote;
    }

    public function setCustomerNote(?string $customerNote): void
    {
        $this->customerNote = $customerNote;
    }

    public function getLastActivityAt(): \DateTimeImmutable
    {
        return $this->lastActivityAt;
    }

    public function touch(\DateTimeImmutable $now): void
    {
        $this->lastActivityAt = $now;
    }
}
