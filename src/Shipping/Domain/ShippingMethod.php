<?php

declare(strict_types=1);

namespace App\Shipping\Domain;

use App\Shared\Domain\Translation\Translatable;
use App\Shared\Domain\Translation\TranslatableTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @implements Translatable<ShippingMethodTranslation>
 */
#[ORM\Entity]
#[ORM\Table(name: 'shipping_method')]
#[UniqueEntity(fields: ['code'])]
class ShippingMethod implements Translatable, \Stringable
{
    /** @use TranslatableTrait<ShippingMethodTranslation> */
    use TranslatableTrait;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 50, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Regex('/^[a-z0-9_]+$/')]
    private string $code;

    #[ORM\Column(length: 20, enumType: Carrier::class)]
    private Carrier $carrier = Carrier::Dhl;

    #[ORM\Column]
    private bool $active = true;

    #[ORM\Column(type: 'integer')]
    private int $position = 0;

    /** Tracking link with a {tracking} placeholder; falls back to the carrier default. */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $trackingUrlTemplate = null;

    /** Free shipping from this order value (gross, minor units); null = never. */
    #[ORM\Column(type: 'integer', nullable: true)]
    #[Assert\PositiveOrZero]
    private ?int $freeShippingThreshold = null;

    #[ORM\Column]
    private bool $supportsPackstation = false;

    /** @var Collection<string, ShippingMethodTranslation> */
    #[ORM\OneToMany(targetEntity: ShippingMethodTranslation::class, mappedBy: 'method', cascade: ['persist', 'remove'], orphanRemoval: true, indexBy: 'locale')]
    #[Assert\Valid]
    private Collection $translations;

    /** @var Collection<int, ShippingRate> */
    #[ORM\OneToMany(targetEntity: ShippingRate::class, mappedBy: 'method', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[Assert\Valid]
    private Collection $rates;

    public function __construct(string $code = '')
    {
        $this->id = Uuid::v7();
        $this->code = $code;
        $this->translations = new ArrayCollection();
        $this->rates = new ArrayCollection();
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
        $this->code = $code;
    }

    public function getCarrier(): Carrier
    {
        return $this->carrier;
    }

    public function setCarrier(Carrier $carrier): void
    {
        $this->carrier = $carrier;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): void
    {
        $this->active = $active;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): void
    {
        $this->position = $position;
    }

    public function getTrackingUrlTemplate(): ?string
    {
        return $this->trackingUrlTemplate;
    }

    public function setTrackingUrlTemplate(?string $trackingUrlTemplate): void
    {
        $this->trackingUrlTemplate = $trackingUrlTemplate;
    }

    public function trackingUrl(string $trackingNumber): ?string
    {
        $template = $this->trackingUrlTemplate ?? $this->carrier->defaultTrackingUrl();

        return null === $template ? null : str_replace('{tracking}', rawurlencode($trackingNumber), $template);
    }

    public function getFreeShippingThreshold(): ?int
    {
        return $this->freeShippingThreshold;
    }

    public function setFreeShippingThreshold(?int $freeShippingThreshold): void
    {
        $this->freeShippingThreshold = $freeShippingThreshold;
    }

    public function isSupportsPackstation(): bool
    {
        return $this->supportsPackstation;
    }

    public function setSupportsPackstation(bool $supportsPackstation): void
    {
        $this->supportsPackstation = $supportsPackstation;
    }

    /**
     * @return Collection<int, ShippingRate>
     */
    public function getRates(): Collection
    {
        return $this->rates;
    }

    public function addRate(ShippingRate $rate): void
    {
        if (!$this->rates->contains($rate)) {
            $rate->setMethod($this);
            $this->rates->add($rate);
        }
    }

    public function removeRate(ShippingRate $rate): void
    {
        $this->rates->removeElement($rate);
    }

    public function getName(string $locale = 'de'): string
    {
        return $this->translation($locale)?->getName() ?? $this->code;
    }

    public function getDescription(string $locale = 'de'): ?string
    {
        return $this->translation($locale)?->getDescription();
    }

    public function __toString(): string
    {
        return $this->getName();
    }
}
