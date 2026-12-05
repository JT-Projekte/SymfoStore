<?php

declare(strict_types=1);

namespace App\Shipping\Domain;

use App\Shared\Domain\Money;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * One price tier of a method within a zone: applies while weight (grams) or order value
 * (minor units) is at most $upTo. The smallest matching tier wins; null = no upper limit.
 */
#[ORM\Entity]
#[ORM\Table(name: 'shipping_rate')]
class ShippingRate
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: ShippingMethod::class, inversedBy: 'rates')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ShippingMethod $method;

    #[ORM\ManyToOne(targetEntity: ShippingZone::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull]
    private ShippingZone $zone;

    #[ORM\Column(length: 20, enumType: RateBasis::class)]
    private RateBasis $basis = RateBasis::Weight;

    #[ORM\Column(type: 'integer', nullable: true)]
    #[Assert\Positive]
    private ?int $upTo = null;

    /** Gross price in minor units. */
    #[ORM\Column(type: 'integer')]
    #[Assert\PositiveOrZero]
    private int $price = 0;

    public function __construct(?ShippingZone $zone = null, int $price = 0, ?int $upTo = null, RateBasis $basis = RateBasis::Weight)
    {
        $this->id = Uuid::v7();
        if (null !== $zone) {
            $this->zone = $zone;
        }
        $this->price = $price;
        $this->upTo = $upTo;
        $this->basis = $basis;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getMethod(): ShippingMethod
    {
        return $this->method;
    }

    public function setMethod(ShippingMethod $method): void
    {
        $this->method = $method;
    }

    public function getZone(): ?ShippingZone
    {
        return $this->zone ?? null;
    }

    public function setZone(?ShippingZone $zone): void
    {
        if (null === $zone) {
            unset($this->zone);

            return;
        }
        $this->zone = $zone;
    }

    public function getBasis(): RateBasis
    {
        return $this->basis;
    }

    public function setBasis(RateBasis $basis): void
    {
        $this->basis = $basis;
    }

    public function getUpTo(): ?int
    {
        return $this->upTo;
    }

    public function setUpTo(?int $upTo): void
    {
        $this->upTo = $upTo;
    }

    public function getPrice(): int
    {
        return $this->price;
    }

    public function setPrice(int $price): void
    {
        $this->price = $price;
    }

    public function getPriceMoney(string $currency): Money
    {
        return Money::ofMinor($this->price, $currency);
    }

    public function matches(int $weightGrams, Money $orderValue): bool
    {
        if (null === $this->upTo) {
            return true;
        }

        return RateBasis::Weight === $this->basis ? $weightGrams <= $this->upTo : $orderValue->amount() <= $this->upTo;
    }
}
