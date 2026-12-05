<?php

declare(strict_types=1);

namespace App\Checkout\Application;

use Symfony\Component\Validator\Constraints as Assert;

final class AddressData
{
    #[Assert\Length(max: 100)]
    public ?string $company = null;

    #[Assert\NotBlank(groups: ['place'])]
    #[Assert\Length(max: 100)]
    public ?string $firstName = null;

    #[Assert\NotBlank(groups: ['place'])]
    #[Assert\Length(max: 100)]
    public ?string $lastName = null;

    /** Street and house number – or "Packstation 123". */
    #[Assert\NotBlank(groups: ['place'])]
    #[Assert\Length(max: 150)]
    public ?string $street = null;

    /** Address addition – or the DHL "Postnummer" for Packstation deliveries. */
    #[Assert\Length(max: 100)]
    public ?string $addition = null;

    #[Assert\NotBlank(groups: ['place'])]
    #[Assert\Length(max: 20)]
    public ?string $postalCode = null;

    #[Assert\NotBlank(groups: ['place'])]
    #[Assert\Length(max: 100)]
    public ?string $city = null;

    #[Assert\NotBlank]
    #[Assert\Country]
    public string $countryCode = 'DE';

    #[Assert\Length(max: 50)]
    public ?string $phone = null;

    /**
     * @param array<string, string|null>|null $data
     */
    public static function fromArray(?array $data): self
    {
        $address = new self();
        foreach (['company', 'firstName', 'lastName', 'street', 'addition', 'postalCode', 'city', 'phone'] as $field) {
            $address->{$field} = $data[$field] ?? null;
        }
        $address->countryCode = (string) ($data['countryCode'] ?? 'DE');

        return $address;
    }

    /**
     * @return array<string, string|null>
     */
    public function toArray(): array
    {
        return [
            'company' => $this->company,
            'firstName' => $this->firstName,
            'lastName' => $this->lastName,
            'street' => $this->street,
            'addition' => $this->addition,
            'postalCode' => $this->postalCode,
            'city' => $this->city,
            'countryCode' => strtoupper($this->countryCode),
            'phone' => $this->phone,
        ];
    }

    public function isPackstation(): bool
    {
        return str_starts_with(mb_strtolower(trim((string) $this->street)), 'packstation');
    }
}
