<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\Messenger;

use App\Catalog\Application\Message\IndexProducts;
use App\Catalog\Infrastructure\Search\ProductIndexer;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class IndexProductsHandler
{
    public function __construct(private ProductIndexer $indexer)
    {
    }

    public function __invoke(IndexProducts $message): void
    {
        $this->indexer->index($message->productIds);
    }
}
