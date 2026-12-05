<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class StorefrontTest extends WebTestCase
{
    public function testHomePageShowsFeaturedProducts(): void
    {
        $client = self::createClient();
        $crawler = $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Gute Dinge');
        self::assertGreaterThan(4, $crawler->filter('article')->count());
        self::assertSelectorExists('link[rel="canonical"]');
        self::assertSelectorExists('a[hreflang="en"]');
    }

    public function testEnglishHomePage(): void
    {
        $client = self::createClient();
        $client->request('GET', '/en');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Good things');
        self::assertSelectorExists('html[lang="en"]');
    }

    public function testCategoryListingWithFiltersAndSorting(): void
    {
        $client = self::createClient();
        $crawler = $client->request('GET', '/t-shirts');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'T-Shirts');
        self::assertSelectorTextContains('#results-heading', '9 Produkte');
        self::assertSelectorNotExists('meta[name="robots"][content="noindex,follow"]');

        // Filter by the colour "Rot" (two red shirts in the demo data).
        $redInput = $crawler->filter('input[name="f[color][]"]')->reduce(
            static fn ($node): bool => str_contains((string) $node->closest('label')?->text(), 'Rot'),
        );
        self::assertCount(1, $redInput);
        $crawler = $client->request('GET', '/t-shirts', ['f' => ['color' => [$redInput->attr('value')]], 'sort' => 'price_asc']);

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('#results-heading', '2 Produkte');
        self::assertSelectorExists('meta[name="robots"][content="noindex,follow"]');
        $prices = $crawler->filter('article p .font-semibold')->each(static fn ($n): string => $n->text());
        self::assertSame(["ab 22,90\u{a0}€", "ab 27,90\u{a0}€"], $prices);
    }

    public function testParentCategoryIncludesSubcategoryProducts(): void
    {
        $client = self::createClient();
        $client->request('GET', '/kleidung');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('#results-heading', '18 Produkte');
    }

    public function testProductPageAndCanonicalRedirects(): void
    {
        $client = self::createClient();
        $crawler = $client->request('GET', '/t-shirts/basic-t-shirt');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Basic T-Shirt');
        self::assertSelectorTextContains('[data-controller~="live"]', '19,90');
        self::assertSelectorTextContains('[data-controller~="live"]', 'inkl. MwSt.');
        self::assertStringEndsWith('/t-shirts/basic-t-shirt', (string) $crawler->filter('link[rel="canonical"]')->attr('href'));

        // Same product under another category → 301 to the canonical URL.
        $client->request('GET', '/kleidung/basic-t-shirt');
        self::assertResponseRedirects('/t-shirts/basic-t-shirt', 301);

        // English page with its own translated name and German alternate link.
        $client->request('GET', '/en/t-shirts/basic-t-shirt');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Basic t-shirt');
        self::assertSelectorExists('link[hreflang="de"][href$="/t-shirts/basic-t-shirt"]');

        // German category slug inside the English URL → English canonical URL.
        $client->request('GET', '/en/kleidung/basic-t-shirt');
        self::assertResponseRedirects('/en/t-shirts/basic-t-shirt', 301);
    }

    public function testUnknownPagesReturn404(): void
    {
        $client = self::createClient();
        $client->request('GET', '/does-not-exist');
        self::assertResponseStatusCodeSame(404);

        $client->request('GET', '/t-shirts/does-not-exist');
        self::assertResponseStatusCodeSame(404);
    }

    public function testSearch(): void
    {
        $client = self::createClient();
        $client->request('GET', '/suche', ['q' => 'hoodie']);

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('meta[name="robots"][content="noindex,follow"]');
        self::assertSelectorTextContains('main', 'Classic Hoodie');

        $client->request('GET', '/suche', ['q' => 'xyzunbekannt']);
        self::assertSelectorTextContains('main', 'keine Produkte gefunden');

        // SKU search
        $client->request('GET', '/suche', ['q' => 'MUG-XL']);
        self::assertSelectorTextContains('main', 'Becher XL');
    }

    public function testDigitalProductsAreAlwaysAvailable(): void
    {
        $client = self::createClient();
        $client->request('GET', '/e-books');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextNotContains('main', 'Derzeit nicht verfügbar');
    }
}
