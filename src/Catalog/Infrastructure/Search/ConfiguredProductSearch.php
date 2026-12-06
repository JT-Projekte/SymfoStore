<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\Search;

use App\Catalog\Application\Query\ProductListing;
use App\Catalog\Application\Query\ProductListingCriteria;
use App\Catalog\Application\Search\ProductSearchInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/**
 * Uses Meilisearch when configured, MySQL otherwise – and also when filters or a
 * non-relevance sort are requested (handled by the database) or Meilisearch is down.
 */
#[AsAlias(ProductSearchInterface::class)]
final readonly class ConfiguredProductSearch implements ProductSearchInterface
{
    public function __construct(
        private MeilisearchClient $client,
        private MeilisearchProductSearch $meilisearch,
        private MysqlProductSearch $mysql,
        private LoggerInterface $logger,
    ) {
    }

    public function search(string $term, ProductListingCriteria $criteria): ProductListing
    {
        if ($this->client->isEnabled() && !$criteria->hasFilters() && 'default' === $criteria->sort) {
            try {
                return $this->meilisearch->search($term, $criteria);
            } catch (\Throwable $e) {
                $this->logger->warning('Meilisearch unavailable, falling back to MySQL search.', ['exception' => $e]);
            }
        }

        return $this->mysql->search($term, clone $criteria);
    }
}
