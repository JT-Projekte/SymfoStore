<?php

declare(strict_types=1);

namespace App\Seo\Application;

use App\Catalog\Domain\Category;
use App\Catalog\Domain\Media;
use App\Catalog\Domain\Product;
use App\Catalog\UI\Storefront\CatalogUrlGenerator;
use App\Content\Domain\Page;
use App\Settings\Application\ShopSettingsProvider;
use Doctrine\ORM\EntityManagerInterface;
use League\Flysystem\FilesystemOperator;
use Liip\ImagineBundle\Imagine\Cache\CacheManager;
use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Writes XML sitemaps (one set per locale, with hreflang alternates and product images)
 * into the private storage; SitemapController serves them. Runs asynchronously (daily
 * schedule, after catalog imports) and via `symfostore:sitemap:generate`.
 */
final readonly class SitemapGenerator
{
    public const string DIR = 'sitemaps';
    public const int MAX_URLS = 45000;
    private const array LEGAL_ROUTES = ['legal_imprint', 'legal_terms', 'legal_privacy', 'legal_withdrawal', 'legal_shipping_payment'];

    public function __construct(
        private EntityManagerInterface $em,
        private CatalogUrlGenerator $catalogUrls,
        private UrlGeneratorInterface $urls,
        private ShopSettingsProvider $settings,
        private CacheManager $images,
        private ClockInterface $clock,
        #[Target('private.storage')]
        private FilesystemOperator $storage,
    ) {
    }

    /**
     * @return int number of URLs per locale
     */
    public function generate(): int
    {
        $locales = $this->settings->get()->enabledLocales;
        $entries = [];

        $entries[] = ['urls' => $this->routeUrls('home', $locales), 'lastmod' => null, 'priority' => '1.0', 'image' => null];
        foreach ($this->em->createQuery('SELECT c FROM '.Category::class.' c WHERE c.active = true')->toIterable() as $category) {
            \assert($category instanceof Category);
            if (!$this->isVisible($category)) {
                continue;
            }
            $urls = [];
            foreach ($locales as $locale) {
                $urls[$locale] = $this->catalogUrls->categoryUrl($category, $locale, true);
            }
            $entries[] = ['urls' => $urls, 'lastmod' => $category->getUpdatedAt(), 'priority' => '0.8', 'image' => null];
        }

        $i = 0;
        foreach ($this->em->createQuery('SELECT p FROM '.Product::class.' p WHERE p.active = true')->toIterable() as $product) {
            \assert($product instanceof Product);
            if ($product->getActiveVariants()->isEmpty()) {
                continue;
            }
            $urls = [];
            foreach ($locales as $locale) {
                $urls[$locale] = $this->catalogUrls->productUrl($product, $locale, true);
            }
            $cover = $product->getCoverImage();
            $entries[] = [
                'urls' => $urls,
                'lastmod' => $product->getUpdatedAt(),
                'priority' => '0.6',
                'image' => $cover instanceof Media ? $this->images->getBrowserPath($cover->getPath(), 'detail_2x') : null,
            ];
            if (0 === ++$i % 200) {
                $this->em->clear();
            }
        }

        $entries[] = ['urls' => $this->routeUrls('blog_index', $locales), 'lastmod' => null, 'priority' => '0.5', 'image' => null];
        // Blog posts and pages exist per language (no hreflang alternates).
        foreach ($this->em->createQuery('SELECT p FROM '.Page::class.' p WHERE p.active = true AND p.publishedAt <= :now')->setParameter('now', $this->clock->now())->toIterable() as $page) {
            \assert($page instanceof Page);
            if (!\in_array($page->getLocale(), $locales, true)) {
                continue;
            }
            $route = Page::POST === $page->getType() ? 'blog_post' : 'content_page';
            $entries[] = ['urls' => [$page->getLocale() => $this->urls->generate($route, ['slug' => $page->getSlug(), '_locale' => $page->getLocale()], UrlGeneratorInterface::ABSOLUTE_URL)], 'lastmod' => $page->getUpdatedAt(), 'priority' => '0.5', 'image' => null];
        }

        foreach (self::LEGAL_ROUTES as $route) {
            $entries[] = ['urls' => $this->routeUrls($route, $locales), 'lastmod' => null, 'priority' => '0.2', 'image' => null];
        }

        $this->write($entries, $locales);

        return \count($entries);
    }

    /**
     * @param list<array{urls: array<string, string>, lastmod: ?\DateTimeImmutable, priority: string, image: ?string}> $entries
     * @param list<string>                                                                                             $locales
     */
    private function write(array $entries, array $locales): void
    {
        $now = $this->clock->now();
        $files = [];
        foreach ($locales as $locale) {
            foreach (array_chunk($entries, self::MAX_URLS) as $n => $chunk) {
                $name = \sprintf('sitemap-%s-%d.xml', $locale, $n + 1);
                $this->storage->write(self::DIR.'/'.$name, $this->urlset($chunk, $locale));
                $files[] = $name;
            }
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($files as $name) {
            $xml .= \sprintf("<sitemap><loc>%s</loc><lastmod>%s</lastmod></sitemap>\n", $this->e($this->urls->generate('seo_sitemap_file', ['name' => $name], UrlGeneratorInterface::ABSOLUTE_URL)), $now->format(\DATE_ATOM));
        }
        $this->storage->write(self::DIR.'/index.xml', $xml.'</sitemapindex>'."\n");

        // Remove chunks left over from a previously larger catalog.
        foreach ($this->storage->listContents(self::DIR) as $item) {
            $base = basename($item->path());
            if ('index.xml' !== $base && !\in_array($base, $files, true)) {
                $this->storage->delete($item->path());
            }
        }
    }

    /**
     * @param list<array{urls: array<string, string>, lastmod: ?\DateTimeImmutable, priority: string, image: ?string}> $entries
     */
    private function urlset(array $entries, string $locale): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">'."\n";
        foreach ($entries as $entry) {
            if (!isset($entry['urls'][$locale])) {
                continue;
            }
            $xml .= '<url><loc>'.$this->e($entry['urls'][$locale]).'</loc>';
            if ($entry['lastmod'] instanceof \DateTimeImmutable) {
                $xml .= '<lastmod>'.$entry['lastmod']->format('Y-m-d').'</lastmod>';
            }
            $xml .= '<priority>'.$entry['priority'].'</priority>';
            if (\count($entry['urls']) > 1) {
                foreach ($entry['urls'] as $alt => $url) {
                    $xml .= \sprintf('<xhtml:link rel="alternate" hreflang="%s" href="%s"/>', $alt, $this->e($url));
                }
            }
            if (null !== $entry['image']) {
                $xml .= '<image:image><image:loc>'.$this->e($entry['image']).'</image:loc></image:image>';
            }
            $xml .= "</url>\n";
        }

        return $xml.'</urlset>'."\n";
    }

    /**
     * @param list<string> $locales
     *
     * @return array<string, string>
     */
    private function routeUrls(string $route, array $locales): array
    {
        $urls = [];
        foreach ($locales as $locale) {
            $urls[$locale] = $this->urls->generate($route, ['_locale' => $locale], UrlGeneratorInterface::ABSOLUTE_URL);
        }

        return $urls;
    }

    private function isVisible(Category $category): bool
    {
        for ($c = $category->getParent(); $c instanceof Category; $c = $c->getParent()) {
            if (!$c->isActive()) {
                return false;
            }
        }

        return true;
    }

    private function e(string $value): string
    {
        return htmlspecialchars($value, \ENT_XML1 | \ENT_QUOTES, 'UTF-8');
    }
}
