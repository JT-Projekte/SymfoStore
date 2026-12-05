<?php

declare(strict_types=1);

namespace App\Checkout\Application;

/**
 * The order could not be placed; messages are translation keys shown to the customer.
 */
final class CheckoutException extends \DomainException
{
    /**
     * @param list<string> $errors
     */
    public function __construct(public readonly array $errors)
    {
        parent::__construct(implode(', ', $errors));
    }
}
