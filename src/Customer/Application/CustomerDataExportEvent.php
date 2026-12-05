<?php

declare(strict_types=1);

namespace App\Customer\Application;

use App\Customer\Domain\Customer;

/**
 * Extension point: add a section to the customer's data export.
 */
final class CustomerDataExportEvent
{
    /**
     * @param array<string, mixed> $data
     */
    public function __construct(public readonly Customer $customer, public array $data)
    {
    }
}
