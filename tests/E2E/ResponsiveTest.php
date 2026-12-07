<?php

declare(strict_types=1);

namespace App\Tests\E2E;

use Facebook\WebDriver\Chrome\ChromeDevToolsDriver;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\WebDriverKeys;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\Panther\Client;
use Symfony\Component\Panther\PantherTestCase;

/**
 * Responsive storefront: no horizontal scrolling at phone, tablet and desktop widths, and the
 * mobile menu and filter sheet work with the keyboard. Runs against a shop with demo data:
 *
 *   PANTHER_EXTERNAL_BASE_URI=http://127.0.0.1:8000 vendor/bin/phpunit tests/E2E/ResponsiveTest.php
 *
 * Screenshots of every page and width are written to var/screenshots/ (git-ignored).
 */
#[Group('e2e')]
final class ResponsiveTest extends PantherTestCase
{
    private const array PAGES = [
        'home' => '/',
        'category' => '/kleidung',
        'product' => '/t-shirts/basic-t-shirt',
        'search' => '/suche?q=shirt',
        'cart' => '/warenkorb',
        'login' => '/anmelden',
        'blog' => '/blog',
        'shipping' => '/versand-und-zahlung',
    ];

    private Client $client;
    private ChromeDevToolsDriver $devTools;

    protected function setUp(): void
    {
        $baseUri = $_SERVER['PANTHER_EXTERNAL_BASE_URI'] ?? getenv('PANTHER_EXTERNAL_BASE_URI');
        if (!\is_string($baseUri) || '' === $baseUri) {
            self::markTestSkipped('Set PANTHER_EXTERNAL_BASE_URI to the shop under test.');
        }
        $this->client = self::createPantherClient(['external_base_uri' => rtrim($baseUri, '/')]);
        $driver = $this->client->getWebDriver();
        if (!$driver instanceof RemoteWebDriver) {
            self::markTestSkipped('Device emulation needs Chrome with the DevTools protocol.');
        }
        $this->devTools = new ChromeDevToolsDriver($driver);
        // Decide on cookies once, so the consent sheet does not cover the pages.
        $this->client->request('GET', '/');
        $this->client->executeScript('document.querySelector(\'[data-action="cookie-consent#necessaryOnly"]\')?.click();');
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function widths(): iterable
    {
        yield 'phone' => [375];
        yield 'tablet' => [768];
        yield 'desktop' => [1280];
    }

    #[DataProvider('widths')]
    public function testPagesHaveNoHorizontalOverflow(int $width): void
    {
        $dir = \dirname(__DIR__, 2).'/var/screenshots';
        if (!is_dir($dir)) {
            mkdir($dir, 0o777, true);
        }

        foreach (self::PAGES as $name => $path) {
            $this->viewport($width);
            $this->client->request('GET', $path);
            $this->client->waitFor('main');

            /** @var array{0: int, 1: int, 2: int} $metrics */
            $metrics = $this->client->executeScript('return [document.documentElement.scrollWidth, window.innerWidth, document.documentElement.scrollHeight];');
            self::assertLessThanOrEqual($metrics[1], $metrics[0], \sprintf('%s (%s) scrolls horizontally at %d px.', $name, $path, $width));
            self::assertCount(1, $this->client->getCrawler()->filter('h1'), \sprintf('%s needs exactly one h1.', $name));

            // Full-page screenshot: grow the viewport to the document height.
            $this->viewport($width, max(900, min(8000, $metrics[2])));
            $this->client->takeScreenshot(\sprintf('%s/%s-%d.png', $dir, $name, $width));
        }
    }

    public function testMobileMenuWorksWithTheKeyboard(): void
    {
        $this->viewport(375);
        $this->client->request('GET', '/');
        $this->client->waitFor('a[aria-controls="mobile-menu"]');

        $this->client->executeScript('document.querySelector(\'a[aria-controls="mobile-menu"]\').focus();');
        $this->client->getKeyboard()->sendKeys(WebDriverKeys::ENTER);
        $this->client->waitForVisibility('#mobile-menu');

        self::assertSame('true', $this->attribute('a[aria-controls="mobile-menu"]', 'aria-expanded'));
        self::assertTrue($this->client->executeScript('return document.getElementById("mobile-menu").contains(document.activeElement);'), 'Focus moves into the menu.');
        self::assertTrue($this->client->executeScript('return document.documentElement.hasAttribute("data-scroll-locked");'), 'The page behind is locked.');

        $this->client->getKeyboard()->sendKeys(WebDriverKeys::ESCAPE);
        $this->client->waitForInvisibility('#mobile-menu');

        self::assertSame('false', $this->attribute('a[aria-controls="mobile-menu"]', 'aria-expanded'));
        self::assertTrue($this->client->executeScript('return document.activeElement.matches(\'a[aria-controls="mobile-menu"]\');'), 'Focus returns to the menu button.');
    }

    public function testFilterSheetWorksWithTheKeyboard(): void
    {
        $this->viewport(375);
        $this->client->request('GET', self::PAGES['category']);
        $this->client->waitFor('a[aria-controls="filters"]');

        self::assertFalse($this->client->getCrawler()->filter('#filters')->isDisplayed(), 'Filters are hidden behind a button on phones.');

        $this->client->executeScript('document.querySelector(\'a[aria-controls="filters"]\').focus();');
        $this->client->getKeyboard()->sendKeys(WebDriverKeys::ENTER);
        $this->client->waitForVisibility('#filters');

        self::assertTrue($this->client->executeScript('return document.getElementById("filters").contains(document.activeElement);'), 'Focus moves into the filter sheet.');

        $this->client->getKeyboard()->sendKeys(WebDriverKeys::ESCAPE);
        $this->client->waitForInvisibility('#filters');
        self::assertTrue($this->client->executeScript('return document.activeElement.matches(\'a[aria-controls="filters"]\');'), 'Focus returns to the filter button.');

        // From 1024 px the filters are a visible sidebar without a button.
        $this->viewport(1280);
        $this->client->request('GET', self::PAGES['category']);
        $this->client->waitFor('#filters');
        self::assertTrue($this->client->getCrawler()->filter('#filters')->isDisplayed());
        self::assertFalse($this->client->getCrawler()->filter('a[aria-controls="filters"]')->isDisplayed());
    }

    /**
     * Device emulation: Chrome windows cannot be narrower than ~500 px on every platform.
     */
    private function viewport(int $width, int $height = 900): void
    {
        $this->devTools->execute('Emulation.setDeviceMetricsOverride', [
            'width' => $width,
            'height' => $height,
            'deviceScaleFactor' => 1,
            'mobile' => $width < 1024,
        ]);
    }

    private function attribute(string $selector, string $name): ?string
    {
        return $this->client->getCrawler()->filter($selector)->attr($name);
    }
}
