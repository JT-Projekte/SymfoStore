<?php

declare(strict_types=1);

namespace App\Marketing\Application;

/**
 * Newsletter tool the confirmed subscribers are synchronised to (Brevo, Mailchimp, …).
 * Newsletters themselves are written and sent there.
 */
interface NewsletterProvider
{
    public function name(): string;

    public function subscribe(string $email, string $locale): void;

    public function unsubscribe(string $email): void;
}
