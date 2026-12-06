<?php

declare(strict_types=1);

namespace App\Marketing\Infrastructure\Newsletter;

use App\Marketing\Application\NewsletterProvider;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Mailchimp – needs MAILCHIMP_API_KEY (…-us21) and MAILCHIMP_LIST_ID (audience id).
 * The double opt-in already happened in the shop, so members are added as "subscribed".
 */
final readonly class MailchimpProvider implements NewsletterProvider
{
    public function __construct(
        private HttpClientInterface $http,
        private string $apiKey,
        private string $listId,
    ) {
    }

    public function name(): string
    {
        return 'mailchimp';
    }

    public function subscribe(string $email, string $locale): void
    {
        $this->member($email, 'PUT', ['email_address' => $email, 'status_if_new' => 'subscribed', 'status' => 'subscribed', 'language' => $locale]);
    }

    public function unsubscribe(string $email): void
    {
        $this->member($email, 'PUT', ['email_address' => $email, 'status_if_new' => 'unsubscribed', 'status' => 'unsubscribed']);
    }

    /**
     * @param array<string, string> $body
     */
    private function member(string $email, string $method, array $body): void
    {
        $dataCenter = substr($this->apiKey, (int) strrpos($this->apiKey, '-') + 1);
        $this->http->request($method, \sprintf('https://%s.api.mailchimp.com/3.0/lists/%s/members/%s', $dataCenter, $this->listId, md5(mb_strtolower($email))), [
            'auth_basic' => ['symfostore', $this->apiKey],
            'json' => $body,
        ])->getContent();
    }
}
