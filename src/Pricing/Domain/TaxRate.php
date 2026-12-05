<?php

declare(strict_types=1);

namespace App\Pricing\Domain;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Rate of a tax class for one destination country, in basis points (19 % = 1900).
 */
#[ORM\Entity]
#[ORM\Table(name: 'tax_rate')]
#[ORM\UniqueConstraint(name: 'uniq_tax_rate_class_country', columns: ['tax_class_id', 'country_code'])]
class TaxRate implements \Stringable
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: TaxClass::class, inversedBy: 'rates')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private TaxClass $taxClass;

    #[ORM\Column(length: 2)]
    #[Assert\Country]
    private string $countryCode;

    public function __construct(
        string $countryCode = 'DE',
        #[ORM\Column(type: 'integer')]
        #[Assert\Range(min: 0, max: 10000)]
        private int $rateBasisPoints = 1900,
    ) {
        $this->id = Uuid::v7();
        $this->countryCode = strtoupper($countryCode);
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getTaxClass(): TaxClass
    {
        return $this->taxClass;
    }

    public function setTaxClass(TaxClass $taxClass): void
    {
        $this->taxClass = $taxClass;
    }

    public function getCountryCode(): string
    {
        return $this->countryCode;
    }

    public function setCountryCode(string $countryCode): void
    {
        $this->countryCode = strtoupper($countryCode);
    }

    public function getRateBasisPoints(): int
    {
        return $this->rateBasisPoints;
    }

    public function setRateBasisPoints(int $rateBasisPoints): void
    {
        $this->rateBasisPoints = $rateBasisPoints;
    }

    /**
     * Percentage as decimal string, e.g. "19" or "7.5" – for display and forms only.
     */
    public function getRatePercent(): string
    {
        $whole = intdiv($this->rateBasisPoints, 100);
        $fraction = $this->rateBasisPoints % 100;

        return 0 === $fraction ? (string) $whole : rtrim(\sprintf('%d.%02d', $whole, $fraction), '0');
    }

    public function setRatePercent(string $percent): void
    {
        if (1 !== preg_match('/^\d{1,3}(?:[.,]\d{1,2})?$/', $percent)) {
            throw new \InvalidArgumentException('Invalid tax rate.');
        }
        [$whole, $fraction] = array_pad(explode('.', str_replace(',', '.', $percent)), 2, '0');
        $this->rateBasisPoints = (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
    }

    public function __toString(): string
    {
        return $this->countryCode.' '.$this->getRatePercent().' %';
    }
}
