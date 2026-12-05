<?php

declare(strict_types=1);

namespace App\Customer\Domain\Event;

use App\Shared\Domain\Event\AbstractDomainEvent;

final class CustomerVerified extends AbstractDomainEvent
{
    public function __construct(
        public readonly string $customerId,
        public readonly string $email,
    ) {
        parent::__construct();
    }
}
