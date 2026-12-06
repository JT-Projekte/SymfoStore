<?php

declare(strict_types=1);

namespace App\Tests\E2E;

use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverElement;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\Panther\Client;
use Symfony\Component\Panther\PantherTestCase;

/**
 * Go-live gate: a real browser against a running shop with demo data.
 *
 *   PANTHER_EXTERNAL_BASE_URI=https://staging.example.com vendor/bin/phpunit --group e2e
 *
 * Places a real prepayment order – run it on staging, not on the live shop.
 */
#[Group('e2e')]
final class GoLiveTest extends PantherTestCase
{
    private Client $client;

    protected function setUp(): void
    {
        $baseUri = $_SERVER['PANTHER_EXTERNAL_BASE_URI'] ?? getenv('PANTHER_EXTERNAL_BASE_URI');
        if (!\is_string($baseUri) || '' === $baseUri) {
            self::markTestSkipped('Set PANTHER_EXTERNAL_BASE_URI to the shop under test.');
        }
        $this->client = self::createPantherClient(
            ['external_base_uri' => rtrim($baseUri, '/')],
            [],
            ['capabilities' => ['goog:loggingPrefs' => ['browser' => 'ALL']]],
        );
        $this->client->manage()->deleteAllCookies();
    }

    public function testCustomerCanBuyWithKeyboardFriendlyCheckoutAndNoBrowserErrors(): void
    {
        $client = $this->client;

        // Cookie banner: shown first, gone after a decision (also after reload).
        $client->request('GET', '/');
        $client->waitForVisibility('[data-cookie-consent-target="banner"]');
        $client->getCrawler()->filter('[data-action="cookie-consent#necessaryOnly"]')->click();
        $client->waitForInvisibility('[data-cookie-consent-target="banner"]');
        $client->request('GET', '/');
        self::assertFalse($client->getCrawler()->filter('[data-cookie-consent-target="banner"]')->isDisplayed());

        // Statutory links in the footer.
        foreach (['Impressum', 'Datenschutz', 'AGB', 'Vertrag widerrufen'] as $link) {
            self::assertGreaterThan(0, $client->getCrawler()->filter('footer')->selectLink($link)->count(), $link);
        }

        // Product → cart (Turbo) → checkout.
        $client->request('GET', '/geschirr/keramikbecher');
        $client->waitFor('form[action$="/warenkorb/hinzufuegen"] button[type="submit"]');
        $client->getCrawler()->filter('form[action$="/warenkorb/hinzufuegen"] button[type="submit"]')->click();
        // Turbo stream: confirmation next to the button, mini cart updated, no page change.
        $client->waitFor('#add-to-cart-status a');
        $client->request('GET', '/warenkorb');
        self::assertStringContainsString('Keramikbecher', $client->getCrawler()->filter('main')->text());

        $crawler = $client->request('GET', '/kasse');
        $client->waitFor('form[name="checkout"]');
        $form = $crawler->filter('form[name="checkout"]')->form();
        $values = [
            'checkout[email]' => 'e2e-'.bin2hex(random_bytes(4)).'@example.com',
            'checkout[billingAddress][firstName]' => 'Erika',
            'checkout[billingAddress][lastName]' => 'Ende-zu-Ende',
            'checkout[billingAddress][street]' => 'Testweg 7',
            'checkout[billingAddress][postalCode]' => '10115',
            'checkout[billingAddress][city]' => 'Berlin',
        ];
        foreach ($values as $name => $value) {
            if ($form->has($name)) {
                $form[$name]->setValue($value);
            }
        }
        $prepayment = $this->visible('input[name="checkout[paymentMethod]"][value="prepayment"]');
        if (!$prepayment->isSelected()) {
            $prepayment->click();
        }
        $this->visible('input[name="checkout[acceptTerms]"]')->click();

        // Every visible form control has an accessible name (WCAG 1.3.1 / 4.1.2).
        $unlabelled = $client->executeScript(<<<'JS'
            return [...document.querySelectorAll('form[name="checkout"] input:not([type=hidden]), form[name="checkout"] select, form[name="checkout"] textarea')]
                .filter(el => el.offsetParent !== null)
                .filter(el => !(el.labels && el.labels.length) && !el.getAttribute('aria-label') && !el.getAttribute('aria-labelledby'))
                .map(el => el.name);
            JS);
        self::assertSame([], $unlabelled, 'form controls without label');

        $button = $this->visible('button[name="checkout[place]"]');
        self::assertSame('Zahlungspflichtig bestellen', trim($button->getText()));
        $button->click();

        $client->waitForElementToContain('h1', 'Vielen Dank');
        self::assertNotFalse(mb_stripos($client->getCrawler()->filter('main')->text(), 'überweis'), 'bank transfer instructions');

        // No JavaScript errors and no CSP violations on any page of the journey.
        $errors = array_filter(
            $client->manage()->getLog('browser'),
            static fn (array $entry): bool => 'SEVERE' === $entry['level'] && 1 !== preg_match('/favicon|net::ERR_(NETWORK_CHANGED|ABORTED)/', $entry['message']),
        );
        self::assertSame([], array_values(array_map(static fn (array $e): string => $e['message'], $errors)), 'browser console errors');
    }

    /**
     * Scrolls the element to the middle of the viewport so sticky bars cannot cover it.
     */
    private function visible(string $selector): WebDriverElement
    {
        $element = $this->client->findElement(WebDriverBy::cssSelector($selector));
        $this->client->executeScript('arguments[0].scrollIntoView({block: "center"})', [$element]);

        return $element;
    }

    public function testPagesHaveLanguageAltTextsAndOneH1(): void
    {
        foreach (['/', '/geschirr', '/geschirr/keramikbecher', '/warenkorb', '/widerruf', '/en'] as $path) {
            $this->client->request('GET', $path);
            $result = $this->client->executeScript(<<<'JS'
                return {
                    lang: document.documentElement.lang,
                    h1: document.querySelectorAll('h1').length,
                    imagesWithoutAlt: [...document.querySelectorAll('img:not([alt])')].map(i => i.src),
                    skipLink: !!document.querySelector('a[href="#main"]'),
                };
                JS);
            self::assertNotSame('', $result['lang'], $path);
            self::assertSame(1, $result['h1'], $path.': exactly one h1');
            self::assertSame([], $result['imagesWithoutAlt'], $path);
            self::assertTrue($result['skipLink'], $path.': skip link');
        }
    }
}
