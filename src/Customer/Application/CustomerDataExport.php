<?php

declare(strict_types=1);

namespace App\Customer\Application;

use App\Customer\Domain\Address;
use App\Customer\Domain\Customer;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

/**
 * GDPR Art. 15/20: machine-readable export of a customer's data. Other modules
 * (orders, newsletter, …) contribute their data via CustomerDataExportEvent.
 */
final readonly class CustomerDataExport
{
    public function __construct(private EventDispatcherInterface $dispatcher)
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function export(Customer $customer): array
    {
        $event = new CustomerDataExportEvent($customer, [
            'exportedAt' => (new \DateTimeImmutable())->format(\DATE_ATOM),
            'profile' => [
                'email' => $customer->getEmail(),
                'salutation' => $customer->getSalutation(),
                'firstName' => $customer->getFirstName(),
                'lastName' => $customer->getLastName(),
                'locale' => $customer->getLocale(),
                'registeredAt' => $customer->getCreatedAt()->format(\DATE_ATOM),
                'verifiedAt' => $customer->getVerifiedAt()?->format(\DATE_ATOM),
                'lastLoginAt' => $customer->getLastLoginAt()?->format(\DATE_ATOM),
                'customerGroup' => $customer->getGroup()?->getName(),
            ],
            'newsletter' => [
                'optIn' => $customer->isNewsletterOptIn(),
                'optInAt' => $customer->getNewsletterOptInAt()?->format(\DATE_ATOM),
                'optInIp' => $customer->getNewsletterOptInIp(),
            ],
            'addresses' => array_values(array_map(static fn (Address $a): array => $a->toSnapshot(), $customer->getAddresses()->toArray())),
        ]);
        $this->dispatcher->dispatch($event);

        return $event->data;
    }
}
