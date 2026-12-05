<?php

declare(strict_types=1);

namespace App\Catalog\Application\Search;

use App\Catalog\Application\Query\ProductListing;
use App\Catalog\Application\Query\ProductListingCriteria;

/**
 * Full-text product search. v1: MySQL FULLTEXT (MysqlProductSearch).
 * A Meilisearch adapter can replace it via the service alias.
 */
interface ProductSearchInterface
{
    public function search(string $term, ProductListingCriteria $criteria): ProductListing;
}
