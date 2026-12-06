<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\Search;

use App\Catalog\Application\Query\ProductListing;
use App\Catalog\Application\Query\ProductListingCriteria;
use App\Catalog\Application\Query\ProductListingQuery;
use App\Catalog\Application\Search\ProductSearchInterface;

/**
 * Typo-tolerant search with Meilisearch; prices, stock and images still come from the
 * database (cards), so the index only needs searchable text.
 */
final readonly class MeilisearchProductSearch implements ProductSearchInterface
{
    public function __construct(
        private MeilisearchClient $client,
        private ProductListingQuery $listing,
    ) {
    }

    public function search(string $term, ProductListingCriteria $criteria): ProductListing
    {
        $result = $this->client->request('POST', '/indexes/'.$this->client->indexName($criteria->locale).'/search', [
            'q' => $term,
            'limit' => $criteria->perPage,
            'offset' => $criteria->offset(),
            'attributesToRetrieve' => ['id'],
        ]);
        /** @var list<array{id: string}> $hits */
        $hits = $result['hits'] ?? [];
        $total = (int) ($result['estimatedTotalHits'] ?? \count($hits));

        return new ProductListing(
            $this->listing->cardsByIds(array_map(static fn (array $h): string => $h['id'], $hits), $criteria->locale),
            $total,
            $criteria->page,
            $criteria->perPage,
        );
    }
}
