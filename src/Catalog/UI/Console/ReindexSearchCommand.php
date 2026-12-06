<?php

declare(strict_types=1);

namespace App\Catalog\UI\Console;

use App\Catalog\Infrastructure\Search\MeilisearchClient;
use App\Catalog\Infrastructure\Search\ProductIndexer;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'symfostore:search:reindex', description: 'Rebuilds the Meilisearch product indexes')]
final readonly class ReindexSearchCommand
{
    public function __construct(
        private MeilisearchClient $client,
        private ProductIndexer $indexer,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        if (!$this->client->isEnabled()) {
            $io->note('MEILISEARCH_URL is not set – the MySQL full-text search is used, nothing to index.');

            return Command::SUCCESS;
        }
        $count = $this->indexer->reindexAll();
        $io->success(\sprintf('%d products sent to Meilisearch (indexing runs in the background).', $count));

        return Command::SUCCESS;
    }
}
