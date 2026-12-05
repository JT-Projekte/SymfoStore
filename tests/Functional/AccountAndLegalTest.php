<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Customer\Domain\Customer;
use App\Order\Application\CancelUnpaidOrders;
use App\Settings\Application\Demo\DemoDataLoader;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class AccountAndLegalTest extends WebTestCase
{
    use CheckoutHelperTrait;

    public function testLegalPagesAndShippingCosts(): void
    {
        $client = self::createClient();
        foreach (['/impressum' => 'Impressum', '/agb' => 'Allgemeine Geschäftsbedingungen', '/datenschutz' => 'Datenschutz', '/widerrufsbelehrung' => 'Widerrufsbelehrung', '/widerrufsformular' => 'Muster-Widerrufsformular', '/en/terms' => 'Terms'] as $url => $title) {
            $client->request('GET', $url);
            self::assertResponseIsSuccessful($url);
            self::assertSelectorTextContains('h1', $title);
        }
        $client->request('GET', '/versand-und-zahlung');
        self::assertSelectorTextContains('main', 'DHL Paket');
        self::assertSelectorTextContains('main', 'versandkostenfrei ab 50,00');
        self::assertSelectorExists('footer a[href="/agb"]');
    }

    public function testCustomerAccountOrdersAddressesAndDataExport(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $customer = $this->em()->getRepository(Customer::class)->findOneBy(['email' => DemoDataLoader::CUSTOMER_EMAIL]);
        self::assertNotNull($customer);
        $client->loginUser($customer, 'main');

        $this->addToCart($client, 'BAG-TOTE');
        $this->checkout($client, 'prepayment');
        $order = $this->lastOrder();
        self::assertSame(DemoDataLoader::CUSTOMER_EMAIL, $order->getEmail());

        $client->request('GET', '/konto/bestellungen');
        self::assertSelectorTextContains('main', $order->getNumber());
        $client->request('GET', '/konto/bestellungen/'.$order->getNumber());
        self::assertResponseIsSuccessful();

        // Another customer's order is not visible
        $client->request('GET', '/konto/bestellungen/99999999');
        self::assertResponseStatusCodeSame(404);

        // Address book
        $crawler = $client->request('GET', '/konto/adressen/neu');
        $client->submit($crawler->filter('main form')->form([
            'address[firstName]' => 'Max', 'address[lastName]' => 'Mustermann', 'address[street]' => 'Packstation 101',
            'address[addition]' => '12345678', 'address[postalCode]' => '20095', 'address[city]' => 'Hamburg', 'address[countryCode]' => 'DE',
        ]));
        self::assertResponseRedirects('/konto/adressen');
        $client->followRedirect();
        self::assertSelectorTextContains('main', 'Packstation 101');

        // Data export (GDPR)
        $crawler = $client->request('GET', '/konto/datenschutz');
        $client->submit($crawler->filter('form[action$="/export"]')->form());
        self::assertResponseIsSuccessful();
        $data = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame(DemoDataLoader::CUSTOMER_EMAIL, $data['profile']['email']);
        self::assertSame($order->getNumber(), $data['orders'][0]['number'] ?? null);

        // Deletion request
        $crawler = $client->request('GET', '/konto/datenschutz');
        $client->submit($crawler->filter('form[action$="/loeschen"]')->form());
        $client->followRedirect();
        self::assertSelectorTextContains('main', 'beantragt');
    }

    public function testUnpaidOrdersAreCancelledAfterTheDeadline(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $this->addToCart($client, 'CANDLE-CEDAR', 2);
        $this->checkout($client, 'prepayment');
        $order = $this->lastOrder();

        // Not yet due
        self::assertSame([], self::getContainer()->get(CancelUnpaidOrders::class)->run());

        $this->em()->getConnection()->executeStatement('UPDATE shop_order SET placed_at = DATE_SUB(NOW(), INTERVAL 8 DAY) WHERE id = ?', [$order->getId()->toBinary()]);
        $this->em()->clear();
        self::assertSame([$order->getNumber()], self::getContainer()->get(CancelUnpaidOrders::class)->run());

        $order = $this->lastOrder();
        self::assertSame('cancelled', $order->getState());
        self::assertSame('failed', $order->getPaymentState());
    }
}
