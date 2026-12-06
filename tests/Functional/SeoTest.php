<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Catalog\Domain\ProductTranslation;
use App\Catalog\UI\Storefront\CatalogUrlGenerator;
use App\Seo\Application\SitemapGenerator;
use App\Seo\Domain\NotFoundLog;
use App\Seo\Domain\Redirect;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class SeoTest extends WebTestCase
{
    use AdminTestTrait;

    use CheckoutHelperTrait;

    public function testProductPageHasMetaOpenGraphAndStructuredData(): void
    {
        $client = self::createClient();
        $url = $this->productPath('MUG-CLASSIC');
        $crawler = $client->request('GET', $url);
        self::assertResponseIsSuccessful();

        self::assertStringEndsWith('| SymfoStore Demo', $crawler->filter('title')->text());
        self::assertSame('product', $crawler->filter('meta[property="og:type"]')->attr('content'));
        self::assertStringContainsString('/media/cache/resolve/og/', (string) $crawler->filter('meta[property="og:image"]')->attr('content'));

        $graphs = $crawler->filter('script[type="application/ld+json"]')->each(static fn ($node): array => json_decode($node->text(), true, 512, \JSON_THROW_ON_ERROR));
        $byType = array_column($graphs, null, '@type');
        self::assertArrayHasKey('Product', $byType);
        self::assertArrayHasKey('BreadcrumbList', $byType);
        $offer = $byType['Product']['offers'];
        self::assertSame('EUR', $offer['priceCurrency']);
        self::assertMatchesRegularExpression('/^\d+\.\d{2}$/', $offer['price'] ?? $offer['lowPrice']);
        self::assertSame('Startseite', $byType['BreadcrumbList']['itemListElement'][0]['name']);

        $crawler = $client->request('GET', '/');
        $types = $crawler->filter('script[type="application/ld+json"]')->each(static fn ($node): string => json_decode($node->text(), true, 512, \JSON_THROW_ON_ERROR)['@type']);
        self::assertSame(['Organization', 'WebSite'], $types);
    }

    public function testJsonLdCannotBreakOutOfTheScriptTag(): void
    {
        $client = self::createClient();
        $translation = $this->variant('MUG-CLASSIC')->getProduct()->translation('de');
        self::assertInstanceOf(ProductTranslation::class, $translation);
        $translation->setName('Tasse </script><script>alert(1)</script>');
        $this->em()->flush();

        $client->request('GET', $this->productPath('MUG-CLASSIC'));
        self::assertResponseIsSuccessful();
        self::assertStringNotContainsString('<script>alert(1)', (string) $client->getResponse()->getContent());
    }

    public function testSitemapAndRobots(): void
    {
        $client = self::createClient();
        self::getContainer()->get(SitemapGenerator::class)->generate();
        $client->request('GET', '/sitemap.xml');
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'application/xml; charset=UTF-8');
        $index = simplexml_load_string((string) $client->getResponse()->getContent());
        self::assertNotFalse($index);
        self::assertCount(2, $index->sitemap, 'one sitemap per language');

        $client->request('GET', '/sitemap/sitemap-de-1.xml');
        self::assertResponseIsSuccessful();
        $xml = (string) $client->getResponse()->getContent();
        self::assertStringContainsString($this->productPath('MUG-CLASSIC').'</loc>', $xml);
        self::assertStringContainsString('hreflang="en"', $xml);
        self::assertStringContainsString('<image:loc>', $xml);
        self::assertStringNotContainsString('/kasse', $xml);

        $client->request('GET', '/sitemap/sitemap-xx-9.xml');
        self::assertResponseStatusCodeSame(404);

        $client->request('GET', '/robots.txt');
        self::assertResponseIsSuccessful();
        $robots = (string) $client->getResponse()->getContent();
        self::assertStringContainsString('Disallow: /kasse', $robots);
        self::assertStringContainsString('Sitemap: http://localhost/sitemap.xml', $robots);
    }

    public function testRenamedProductRedirectsFromTheOldSlug(): void
    {
        $client = self::createClient();
        $oldPath = $this->productPath('MUG-CLASSIC');
        $translation = $this->variant('MUG-CLASSIC')->getProduct()->translation('de');
        self::assertInstanceOf(ProductTranslation::class, $translation);
        $translation->setSlug('lieblingstasse');
        $this->em()->flush();

        $client->request('GET', $oldPath);
        self::assertResponseRedirects(\dirname($oldPath).'/lieblingstasse', 301);
    }

    public function testNotFoundIsLoggedAndManualRedirectsApply(): void
    {
        $client = self::createClient();
        $client->request('GET', '/alter-shop/artikel-123', server: ['HTTP_REFERER' => 'https://example.org/blog?user=max@example.com']);
        self::assertResponseStatusCodeSame(404);
        $client->request('GET', '/alter-shop/artikel-123', server: ['HTTP_REFERER' => 'https://example.org/blog?user=max@example.com#top']);

        $log = $this->em()->getRepository(NotFoundLog::class)->findOneBy(['path' => '/alter-shop/artikel-123']);
        self::assertInstanceOf(NotFoundLog::class, $log);
        self::assertSame(2, $log->getHits());
        self::assertSame('https://example.org/blog', $log->getLastReferer(), 'no query string (personal data) is stored');

        // Back office: create the redirect from the 404 entry.
        $this->loginAdmin($client);
        $crawler = $client->request('GET', '/admin/not-found-log');
        self::assertResponseIsSuccessful();
        $link = $crawler->filter('a.action-createRedirect')->link();
        $crawler = $client->click($link);
        self::assertResponseIsSuccessful();
        $form = $crawler->filter('form[name="Redirect"]')->form();
        self::assertSame('/alter-shop/artikel-123', $form->getValues()['Redirect[fromPath]'] ?? null);
        $form['Redirect[toPath]'] = '/kueche';
        $client->submit($form);
        self::assertResponseRedirects();

        $this->em()->clear();
        self::assertNull($this->em()->getRepository(NotFoundLog::class)->findOneBy(['path' => '/alter-shop/artikel-123']), 'handled 404 entries are removed');
        self::assertInstanceOf(Redirect::class, $this->em()->getRepository(Redirect::class)->findOneBy(['fromPath' => '/alter-shop/artikel-123']));

        $client->request('GET', '/alter-shop/artikel-123?ref=1');
        self::assertResponseRedirects('/kueche?ref=1', 301);

        // Scanner noise is not logged, but redirects for legacy .php URLs still work.
        $client->request('GET', '/wp-login.php');
        self::assertResponseStatusCodeSame(404);
        self::assertNull($this->em()->getRepository(NotFoundLog::class)->findOneBy(['path' => '/wp-login.php']));
    }

    private function productPath(string $sku): string
    {
        return self::getContainer()->get(CatalogUrlGenerator::class)->productUrl($this->variant($sku)->getProduct(), 'de');
    }
}
