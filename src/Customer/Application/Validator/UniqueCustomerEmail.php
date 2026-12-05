<?php

declare(strict_types=1);

namespace App\Customer\Application\Validator;

use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_PROPERTY)]
final class UniqueCustomerEmail extends Constraint
{
    public string $message = 'customer.register.email_taken';
}
