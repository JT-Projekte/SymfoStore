<?php

declare(strict_types=1);

namespace App\Cart\Application;

/**
 * User-facing cart error; the message is a translation key.
 */
final class CartException extends \DomainException
{
    /**
     * @param array<string, int|string> $parameters
     */
    public function __construct(string $messageKey, public readonly array $parameters = [])
    {
        parent::__construct($messageKey);
    }
}
