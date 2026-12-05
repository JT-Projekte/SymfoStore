<?php

declare(strict_types=1);

namespace App\Pricing\Domain;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Tax class of a product (e.g. "standard", "reduced", "zero"); the actual rate
 * depends on the destination country (TaxRate). German defaults: 19 %, 7 %, 0 %.
 */
#[ORM\Entity]
#[ORM\Table(name: 'tax_class')]
#[UniqueEntity(fields: ['code'])]
class TaxClass implements \Stringable
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column]
    private bool $isDefault = false;

    /** @var Collection<int, TaxRate> */
    #[ORM\OneToMany(targetEntity: TaxRate::class, mappedBy: 'taxClass', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $rates;

    public function __construct(
        #[ORM\Column(length: 40, unique: true)]
        #[Assert\NotBlank]
        #[Assert\Regex('/^[a-z0-9_]+$/')]
        private string $code,
        #[ORM\Column(length: 100)]
        #[Assert\NotBlank]
        private string $name,
    ) {
        $this->id = Uuid::v7();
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

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function isDefault(): bool
    {
        return $this->isDefault;
    }

    public function setIsDefault(bool $isDefault): void
    {
        $this->isDefault = $isDefault;
    }

    /**
     * @return Collection<int, TaxRate>
     */
    public function getRates(): Collection
    {
        return $this->rates;
    }

    public function addRate(TaxRate $rate): void
    {
        if (!$this->rates->contains($rate)) {
            $rate->setTaxClass($this);
            $this->rates->add($rate);
        }
    }

    public function removeRate(TaxRate $rate): void
    {
        $this->rates->removeElement($rate);
    }

    /**
     * Rate in basis points for the destination country, or null when no rate is configured.
     */
    public function rateFor(string $countryCode): ?int
    {
        foreach ($this->rates as $rate) {
            if ($rate->getCountryCode() === strtoupper($countryCode)) {
                return $rate->getRateBasisPoints();
            }
        }

        return null;
    }

    public function __toString(): string
    {
        return $this->name;
    }
}
