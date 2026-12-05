<?php

declare(strict_types=1);

namespace App\Seo\UI\Storefront;

use App\Seo\Application\SitemapGenerator;
use App\Settings\Application\ShopSettingsProvider;
use League\Flysystem\FilesystemOperator;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final readonly class SitemapController
{
    public function __construct(
        private SitemapGenerator $generator,
        #[Target('private.storage')]
        private FilesystemOperator $storage,
        private ShopSettingsProvider $settings,
        private UrlGeneratorInterface $urls,
    ) {
    }

    #[Route(path: '/sitemap.xml', name: 'seo_sitemap', methods: ['GET'])]
    public function index(): Response
    {
        if (!$this->storage->fileExists(SitemapGenerator::DIR.'/index.xml')) {
            // First request before the scheduled run: generate synchronously.
            $this->generator->generate();
        }

        return $this->xml($this->storage->read(SitemapGenerator::DIR.'/index.xml'));
    }

    #[Route(path: '/sitemap/{name}', name: 'seo_sitemap_file', requirements: ['name' => 'sitemap-[a-z]{2}-\d+\.xml'], methods: ['GET'])]
    public function file(string $name): Response
    {
        $path = SitemapGenerator::DIR.'/'.$name;
        if (!$this->storage->fileExists($path)) {
            throw new NotFoundHttpException();
        }

        return $this->xml($this->storage->read($path));
    }

    #[Route(path: '/robots.txt', name: 'seo_robots', methods: ['GET'])]
    public function robots(): Response
    {
        $custom = trim((string) $this->settings->get()->robotsTxt);
        $content = '' !== $custom ? $custom : implode("\n", [
            'User-agent: *',
            'Disallow: /warenkorb',
            'Disallow: /en/cart',
            'Disallow: /kasse',
            'Disallow: /en/checkout',
            'Disallow: /konto',
            'Disallow: /en/account',
            'Disallow: /suche',
            'Disallow: /en/search',
            'Disallow: /*?*sort=',
        ]);
        if (!str_contains(strtolower($content), 'sitemap:')) {
            $content .= "\n\nSitemap: ".$this->urls->generate('seo_sitemap', [], UrlGeneratorInterface::ABSOLUTE_URL);
        }

        $response = new Response($content."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);

        return $response->setPublic()->setSharedMaxAge(3600);
    }

    private function xml(string $content): Response
    {
        $response = new Response($content, 200, ['Content-Type' => 'application/xml; charset=UTF-8', 'X-Robots-Tag' => 'noindex']);

        return $response->setPublic()->setSharedMaxAge(3600);
    }
}
