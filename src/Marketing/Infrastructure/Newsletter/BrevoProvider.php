<?php

declare(strict_types=1);

namespace App\Marketing\Infrastructure\Newsletter;

use App\Marketing\Application\NewsletterProvider;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Brevo (formerly Sendinblue) – EU provider. Needs BREVO_API_KEY and BREVO_LIST_ID.
 */
final readonly class BrevoProvider implements NewsletterProvider
{
    private const string API = 'https://api.brevo.com/v3';

    public function __construct(
        private HttpClientInterface $http,
        private string $apiKey,
        private int $listId,
    ) {
    }

    public function name(): string
    {
        return 'brevo';
    }

    public function subscribe(string $email, string $locale): void
    {
        $this->http->request('POST', self::API.'/contacts', [
            'headers' => ['api-key' => $this->apiKey, 'accept' => 'application/json'],
            'json' => ['email' => $email, 'listIds' => [$this->listId], 'updateEnabled' => true, 'attributes' => ['LOCALE' => $locale]],
        ])->getStatusCode();
    }

    public function unsubscribe(string $email): void
    {
        $response = $this->http->request('POST', self::API.'/contacts/lists/'.$this->listId.'/contacts/remove', [
            'headers' => ['api-key' => $this->apiKey, 'accept' => 'application/json'],
            'json' => ['emails' => [$email]],
        ]);
        // 400 = contact not in the list – nothing to remove.
        if (!\in_array($response->getStatusCode(), [200, 201, 204, 400], true)) {
            $response->getContent();
        }
    }
}
