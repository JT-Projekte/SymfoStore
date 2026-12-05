<?php

declare(strict_types=1);

namespace App\Pricing\Domain;

use App\Shared\Domain\Money;
use App\Shared\Domain\Timestampable;
use App\Shared\Domain\TimestampableTrait;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'coupon')]
#[UniqueEntity(fields: ['code'])]
class Coupon implements Timestampable, \Stringable
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 40, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Regex('/^[A-Z0-9_-]{3,40}$/', message: 'coupon.code_format')]
    private string $code;

    #[ORM\Column(length: 20, enumType: CouponType::class)]
    private CouponType $type;

    /** Percent in basis points or fixed amount in minor units. */
    #[ORM\Column(type: 'integer')]
    #[Assert\PositiveOrZero]
    private int $value;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $description = null;

    #[ORM\Column]
    private bool $active = true;

    #[ORM\Column(type: 'integer', nullable: true)]
    #[Assert\PositiveOrZero]
    private ?int $minOrderValue = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $validFrom = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $validUntil = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    #[Assert\Positive]
    private ?int $usageLimit = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    #[Assert\Positive]
    private ?int $perCustomerLimit = null;

    #[ORM\Column(type: 'integer')]
    private int $usedCount = 0;

    public function __construct(string $code = '', CouponType $type = CouponType::Percent, int $value = 0)
    {
        $this->id = Uuid::v7();
        $this->code = self::normalize($code);
        $this->type = $type;
        $this->value = $value;
    }

    public static function normalize(string $code): string
    {
        return mb_strtoupper(trim($code));
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function setCode(string $code): void
    {
        $this->code = self::normalize($code);
    }

    public function getType(): CouponType
    {
        return $this->type;
    }

    public function setType(CouponType $type): void
    {
        $this->type = $type;
    }

    public function getValue(): int
    {
        return $this->value;
    }

    public function setValue(int $value): void
    {
        $this->value = $value;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): void
    {
        $this->active = $active;
    }

    public function getMinOrderValue(): ?int
    {
        return $this->minOrderValue;
    }

    public function setMinOrderValue(?int $minOrderValue): void
    {
        $this->minOrderValue = $minOrderValue;
    }

    public function getValidFrom(): ?\DateTimeImmutable
    {
        return $this->validFrom;
    }

    public function setValidFrom(?\DateTimeImmutable $validFrom): void
    {
        $this->validFrom = $validFrom;
    }

    public function getValidUntil(): ?\DateTimeImmutable
    {
        return $this->validUntil;
    }

    public function setValidUntil(?\DateTimeImmutable $validUntil): void
    {
        $this->validUntil = $validUntil;
    }

    public function getUsageLimit(): ?int
    {
        return $this->usageLimit;
    }

    public function setUsageLimit(?int $usageLimit): void
    {
        $this->usageLimit = $usageLimit;
    }

    public function getPerCustomerLimit(): ?int
    {
        return $this->perCustomerLimit;
    }

    public function setPerCustomerLimit(?int $perCustomerLimit): void
    {
        $this->perCustomerLimit = $perCustomerLimit;
    }

    public function getUsedCount(): int
    {
        return $this->usedCount;
    }

    /**
     * Returns a translation key describing why the coupon cannot be used, or null when usable.
     */
    public function rejectionReason(Money $subtotal, \DateTimeImmutable $now): ?string
    {
        return match (true) {
            !$this->active => 'coupon.invalid',
            $this->validFrom instanceof \DateTimeImmutable && $now < $this->validFrom => 'coupon.not_yet_valid',
            $this->validUntil instanceof \DateTimeImmutable && $now > $this->validUntil => 'coupon.expired',
            null !== $this->usageLimit && $this->usedCount >= $this->usageLimit => 'coupon.exhausted',
            null !== $this->minOrderValue && $subtotal->amount() < $this->minOrderValue => 'coupon.min_order_value',
            default => null,
        };
    }

    /**
     * Discount on the (gross) items subtotal; never more than the subtotal.
     */
    public function discountFor(Money $subtotal): Money
    {
        $discount = match ($this->type) {
            CouponType::Percent => $subtotal->percentage(min($this->value, 10_000)),
            CouponType::Fixed => Money::ofMinor($this->value, $subtotal->currency()),
            CouponType::FreeShipping => Money::zero($subtotal->currency()),
        };

        return $discount->min($subtotal);
    }

    public function grantsFreeShipping(): bool
    {
        return CouponType::FreeShipping === $this->type;
    }

    public function registerUsage(): void
    {
        ++$this->usedCount;
    }

    public function __toString(): string
    {
        return $this->code;
    }
}
