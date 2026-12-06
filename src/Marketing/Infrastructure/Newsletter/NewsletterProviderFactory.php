<?php

declare(strict_types=1);

namespace App\Marketing\Infrastructure\Newsletter;

use App\Marketing\Application\NewsletterProvider;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * NEWSLETTER_PROVIDER = brevo | mailchimp | (empty: subscribers are only kept in the shop).
 */
final readonly class NewsletterProviderFactory
{
    public function __construct(
        private HttpClientInterface $http,
        #[Autowire('%env(default::NEWSLETTER_PROVIDER)%')]
        private ?string $provider,
        #[Autowire('%env(default::BREVO_API_KEY)%')]
        private ?string $brevoKey,
        #[Autowire('%env(default::BREVO_LIST_ID)%')]
        private ?string $brevoList,
        #[Autowire('%env(default::MAILCHIMP_API_KEY)%')]
        private ?string $mailchimpKey,
        #[Autowire('%env(default::MAILCHIMP_LIST_ID)%')]
        private ?string $mailchimpList,
    ) {
    }

    public function provider(): ?NewsletterProvider
    {
        return match ($this->provider) {
            'brevo' => new BrevoProvider($this->http, (string) $this->brevoKey, (int) $this->brevoList),
            'mailchimp' => new MailchimpProvider($this->http, (string) $this->mailchimpKey, (string) $this->mailchimpList),
            default => null,
        };
    }
}
