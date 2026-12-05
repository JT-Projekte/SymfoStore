<?php

declare(strict_types=1);

namespace App\Seo\Infrastructure\Messenger;

use App\Seo\Application\Message\GenerateSitemap;
use App\Seo\Application\SitemapGenerator;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class GenerateSitemapHandler
{
    public function __construct(private SitemapGenerator $generator)
    {
    }

    public function __invoke(GenerateSitemap $message): void
    {
        $this->generator->generate();
    }
}
