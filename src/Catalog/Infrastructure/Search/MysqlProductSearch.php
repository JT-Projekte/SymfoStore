<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\Search;

use App\Catalog\Application\Query\ProductListing;
use App\Catalog\Application\Query\ProductListingCriteria;
use App\Catalog\Application\Query\ProductListingQuery;
use App\Catalog\Application\Search\ProductSearchInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(ProductSearchInterface::class)]
final readonly class MysqlProductSearch implements ProductSearchInterface
{
    public function __construct(private ProductListingQuery $listing)
    {
    }

    public function search(string $term, ProductListingCriteria $criteria): ProductListing
    {
        if ('' === ProductListingQuery::booleanModeTerm($term)) {
            return new ProductListing([], 0, 1, $criteria->perPage);
        }
        $criteria->searchTerm = $term;

        return $this->listing->find($criteria);
    }
}
