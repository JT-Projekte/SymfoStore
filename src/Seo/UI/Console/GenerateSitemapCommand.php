<?php

declare(strict_types=1);

namespace App\Seo\UI\Console;

use App\Seo\Application\SitemapGenerator;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'symfostore:sitemap:generate', description: 'Generates the XML sitemaps (also runs daily via the scheduler)')]
final readonly class GenerateSitemapCommand
{
    public function __construct(private SitemapGenerator $generator)
    {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $count = $this->generator->generate();
        $io->success(\sprintf('Sitemap written: %d URLs per language.', $count));

        return Command::SUCCESS;
    }
}
