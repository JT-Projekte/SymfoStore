<?php

declare(strict_types=1);

namespace App\Order\Domain;

use Symfony\Component\Intl\Countries;

/**
 * Immutable copy of an address at order time.
 */
final readonly class AddressSnapshot
{
    public function __construct(
        public string $firstName,
        public string $lastName,
        public string $street,
        public string $postalCode,
        public string $city,
        public string $countryCode,
        public ?string $company = null,
        public ?string $addition = null,
        public ?string $phone = null,
    ) {
    }

    /**
     * @param array<string, string|null> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            (string) ($data['firstName'] ?? ''),
            (string) ($data['lastName'] ?? ''),
            (string) ($data['street'] ?? ''),
            (string) ($data['postalCode'] ?? ''),
            (string) ($data['city'] ?? ''),
            strtoupper((string) ($data['countryCode'] ?? 'DE')),
            '' === ($data['company'] ?? '') ? null : $data['company'],
            '' === ($data['addition'] ?? '') ? null : $data['addition'],
            '' === ($data['phone'] ?? '') ? null : $data['phone'],
        );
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
            'countryCode' => $this->countryCode,
            'phone' => $this->phone,
        ];
    }

    public function fullName(): string
    {
        return trim($this->firstName.' '.$this->lastName);
    }

    /**
     * @return list<string>
     */
    public function lines(): array
    {
        return array_values(array_filter([
            $this->company,
            $this->fullName(),
            $this->street,
            $this->addition,
            $this->postalCode.' '.$this->city,
            'DE' === $this->countryCode ? null : Countries::getName($this->countryCode, 'de'),
        ]));
    }
}
