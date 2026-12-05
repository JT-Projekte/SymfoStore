<?php

declare(strict_types=1);

namespace App\Customer\Domain;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Customer address book entry. Orders never reference this entity – they keep snapshots.
 * Packstation addresses use street = "Packstation <no>" and addition = "<Postnummer>".
 */
#[ORM\Entity]
#[ORM\Table(name: 'customer_address')]
class Address implements \Stringable
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\Length(max: 100)]
    public ?string $company = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    public string $firstName = '';

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    public string $lastName = '';

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 150)]
    public string $street = '';

    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\Length(max: 100)]
    public ?string $addition = null;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 20)]
    public string $postalCode = '';

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    public string $city = '';

    #[ORM\Column(length: 2)]
    #[Assert\NotBlank]
    #[Assert\Country]
    public string $countryCode = 'DE';

    #[ORM\Column(length: 50, nullable: true)]
    #[Assert\Length(max: 50)]
    public ?string $phone = null;

    #[ORM\Column]
    private bool $defaultBilling = false;

    #[ORM\Column]
    private bool $defaultShipping = false;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: Customer::class, inversedBy: 'addresses')]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Customer $customer,
    ) {
        $this->id = Uuid::v7();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getCustomer(): Customer
    {
        return $this->customer;
    }

    public function isDefaultBilling(): bool
    {
        return $this->defaultBilling;
    }

    public function setDefaultBilling(bool $defaultBilling): void
    {
        $this->defaultBilling = $defaultBilling;
    }

    public function isDefaultShipping(): bool
    {
        return $this->defaultShipping;
    }

    public function setDefaultShipping(bool $defaultShipping): void
    {
        $this->defaultShipping = $defaultShipping;
    }

    /**
     * @return array<string, string|null>
     */
    public function toSnapshot(): array
    {
        return [
            'company' => $this->company,
            'firstName' => $this->firstName,
            'lastName' => $this->lastName,
            'street' => $this->street,
            'addition' => $this->addition,
            'postalCode' => $this->postalCode,
            'city' => $this->city,
            'countryCode' => $this->countryCode,
            'phone' => $this->phone,
        ];
    }

    public function __toString(): string
    {
        return \sprintf('%s %s, %s, %s %s', $this->firstName, $this->lastName, $this->street, $this->postalCode, $this->city);
    }
}
