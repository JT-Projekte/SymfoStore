<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Field\ChoiceFormField;

/**
 * Browser helpers for purchase-flow tests (WebTestCase only).
 */
trait CheckoutHelperTrait
{
    use ShopTestTrait;

    private function addToCart(KernelBrowser $client, string $sku, int $quantity = 1): void
    {
        $client->request('POST', '/warenkorb/hinzufuegen', ['variant' => $this->variant($sku)->getId()->toRfc4122(), 'quantity' => $quantity, '_token' => 'csrf-token'], server: ['HTTP_ORIGIN' => 'http://localhost']);
        self::assertResponseRedirects('/warenkorb');
    }

    /**
     * Fills and submits the one-page checkout; returns the redirect target.
     *
     * @param array<string, string> $overrides
     */
    private function checkout(KernelBrowser $client, string $payment = 'prepayment', array $overrides = [], bool $digital = false): string
    {
        $crawler = $client->request('GET', '/kasse');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('button[name="checkout[place]"]', 'Zahlungspflichtig bestellen');

        $form = $crawler->filter('form[name="checkout"]')->form();
        $values = [
            'checkout[billingAddress][firstName]' => 'Gabi',
            'checkout[billingAddress][lastName]' => 'Gast',
            'checkout[billingAddress][street]' => 'Teststraße 1',
            'checkout[billingAddress][postalCode]' => '10115',
            'checkout[billingAddress][city]' => 'Berlin',
            'checkout[billingAddress][countryCode]' => 'DE',
            'checkout[paymentMethod]' => $payment,
            'checkout[acceptTerms]' => '1',
        ] + $overrides;
        if ($form->has('checkout[email]')) {
            $values += ['checkout[email]' => 'gast@example.com'];
        }
        if ($digital) {
            $values['checkout[digitalConsent]'] = '1';
        }
        foreach ($values as $name => $value) {
            $field = $form->has($name) ? $form->get($name) : null;
            if ('1' === $value && $field instanceof ChoiceFormField && 'checkbox' === $field->getType()) {
                $field->tick();
            } else {
                $form[$name] = $value;
            }
        }
        $client->submit($form, [], ['HTTP_ORIGIN' => 'http://localhost']);
        self::assertResponseRedirects();

        return (string) $client->getResponse()->headers->get('Location');
    }
}
