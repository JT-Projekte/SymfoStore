<?php

declare(strict_types=1);

namespace App\Shipping\Infrastructure\Dhl;

use App\Order\Domain\AddressSnapshot;
use App\Settings\Application\ShopSettingsProvider;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Intl\Countries;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * DHL Parcel DE Shipping API v2 ("Post & Paket Deutschland"): creates a shipment and
 * returns the tracking number and the label (PDF). Needs a DHL business customer account.
 */
final readonly class DhlParcelClient
{
    public function __construct(
        private HttpClientInterface $http,
        private ShopSettingsProvider $settings,
        #[Autowire('%env(default::DHL_API_KEY)%')]
        private ?string $apiKey,
        #[Autowire('%env(default::DHL_USERNAME)%')]
        private ?string $username,
        #[Autowire('%env(default::DHL_PASSWORD)%')]
        private ?string $password,
        #[Autowire('%env(default::DHL_BILLING_NUMBER)%')]
        private ?string $billingNumber,
        #[Autowire('%env(bool:default::DHL_SANDBOX)%')]
        private ?bool $sandbox,
    ) {
    }

    public function isConfigured(): bool
    {
        return '' !== (string) $this->apiKey && '' !== (string) $this->username && '' !== (string) $this->billingNumber;
    }

    /**
     * @return array{trackingNumber: string, label: string} label = PDF bytes
     */
    public function createShipment(string $reference, AddressSnapshot $address, ?string $email, int $weightGrams): array
    {
        $settings = $this->settings->get();
        $consignee = $this->consignee($address, $email);
        $response = $this->http->request('POST', $this->baseUrl().'/orders', [
            'query' => ['docFormat' => 'PDF', 'printFormat' => '910-300-700'],
            'headers' => ['dhl-api-key' => (string) $this->apiKey, 'Accept-Language' => 'de-DE'],
            'auth_basic' => [(string) $this->username, (string) $this->password],
            'json' => [
                'profile' => 'STANDARD_GRUPPENPROFIL',
                'shipments' => [[
                    'product' => 'V01PAK',
                    'billingNumber' => (string) $this->billingNumber,
                    'refNo' => str_pad($reference, 8, '0', \STR_PAD_LEFT),
                    'shipper' => [
                        'name1' => mb_substr($settings->companyName, 0, 50),
                        'addressStreet' => mb_substr($settings->street, 0, 50),
                        'postalCode' => $settings->postalCode,
                        'city' => $settings->city,
                        'country' => Countries::getAlpha3Code($settings->countryCode),
                        'email' => $settings->contactEmail,
                    ],
                    'consignee' => $consignee,
                    'details' => ['weight' => ['uom' => 'g', 'value' => max(100, $weightGrams)]],
                ]],
            ],
        ]);
        /** @var array{items?: list<array{shipmentNo?: string, label?: array{b64?: string}, validationMessages?: list<array{validationMessage?: string}>}>, status?: array{detail?: string}} $data */
        $data = $response->toArray(false);
        $item = $data['items'][0] ?? [];
        if (!isset($item['shipmentNo'], $item['label']['b64'])) {
            $messages = array_map(static fn (array $m): string => (string) ($m['validationMessage'] ?? ''), $item['validationMessages'] ?? []);
            throw new \DomainException('DHL: '.trim(implode(' ', array_filter($messages)) ?: ($data['status']['detail'] ?? 'HTTP '.$response->getStatusCode())));
        }

        return ['trackingNumber' => $item['shipmentNo'], 'label' => (string) base64_decode($item['label']['b64'], true)];
    }

    /**
     * @return array<string, string>
     */
    private function consignee(AddressSnapshot $address, ?string $email): array
    {
        $country = Countries::getAlpha3Code($address->countryCode);
        // Packstation: "Packstation 123" + DHL post number in the address addition.
        if (1 === preg_match('/^packstation\s*(\d{3})$/i', trim($address->street), $m) && null !== $address->addition) {
            return ['name' => mb_substr($address->fullName(), 0, 50), 'lockerID' => $m[1], 'postNumber' => preg_replace('/\D/', '', $address->addition) ?? '', 'postalCode' => $address->postalCode, 'city' => $address->city, 'country' => $country];
        }

        return array_filter([
            'name1' => mb_substr($address->company ?? $address->fullName(), 0, 50),
            'name2' => null !== $address->company ? mb_substr($address->fullName(), 0, 50) : null,
            'addressStreet' => mb_substr($address->street, 0, 50),
            'additionalAddressInformation1' => null !== $address->addition ? mb_substr($address->addition, 0, 50) : null,
            'postalCode' => $address->postalCode,
            'city' => $address->city,
            'country' => $country,
            'email' => $email,
        ], static fn (?string $v): bool => null !== $v && '' !== $v);
    }

    private function baseUrl(): string
    {
        return false === $this->sandbox
            ? 'https://api-eu.dhl.com/parcel/de/shipping/v2'
            : 'https://api-sandbox.dhl.com/parcel/de/shipping/v2';
    }
}
