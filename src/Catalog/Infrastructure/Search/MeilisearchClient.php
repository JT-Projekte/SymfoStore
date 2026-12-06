<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\Search;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Minimal Meilisearch REST client (no SDK needed). Disabled when MEILISEARCH_URL is empty.
 */
final readonly class MeilisearchClient
{
    public function __construct(
        private HttpClientInterface $http,
        #[Autowire('%env(default::MEILISEARCH_URL)%')]
        private ?string $url,
        #[Autowire('%env(default::MEILISEARCH_KEY)%')]
        private ?string $key,
        #[Autowire('%env(default::MEILISEARCH_PREFIX)%')]
        private ?string $prefix,
    ) {
    }

    public function isEnabled(): bool
    {
        return null !== $this->url && '' !== $this->url;
    }

    public function indexName(string $locale): string
    {
        return ($this->prefix ?: 'symfostore').'_products_'.$locale;
    }

    /**
     * @param array<string, mixed>|list<mixed>|null $body
     *
     * @return array<string, mixed>
     */
    public function request(string $method, string $path, ?array $body = null): array
    {
        $options = ['timeout' => 3, 'headers' => ['Content-Type' => 'application/json']];
        if (null !== $this->key && '' !== $this->key) {
            $options['auth_bearer'] = $this->key;
        }
        if (null !== $body) {
            $options['json'] = $body;
        }
        /** @var array<string, mixed> $data */
        $data = $this->http->request($method, rtrim((string) $this->url, '/').$path, $options)->toArray();

        return $data;
    }
}
