<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Customer\Domain\Customer;
use App\Order\Application\OrderWorkflow;
use App\Order\Domain\AddressSnapshot;
use App\Order\Domain\OrderReturn;
use App\Payment\Application\PaymentProcessor;
use App\Settings\Application\Demo\DemoDataLoader;
use App\Settings\Application\ShopDefaults;
use App\Settings\Application\ShopSettingsProvider;
use App\Shipping\Domain\Carrier;
use App\Shipping\Domain\ShippingMethod;
use App\Shipping\Infrastructure\Dhl\DhlParcelClient;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\Mailer\Messenger\SendEmailMessage;
use Symfony\Component\Mime\Email;

final class AfterSalesTest extends WebTestCase
{
    use CheckoutHelperTrait;

    public function testCustomerRegistersAReturnForShippedItems(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $customer = $this->em()->getRepository(Customer::class)->findOneBy(['email' => DemoDataLoader::CUSTOMER_EMAIL]);
        self::assertInstanceOf(Customer::class, $customer);
        $client->loginUser($customer, 'main');
        $this->addToCart($client, 'MUG-CLASSIC', 2);
        $this->checkout($client);
        $this->consumeAsync();
        $order = $this->lastOrder();

        $payments = self::getContainer()->get(PaymentProcessor::class);
        $payment = $payments->latestPayment($order);
        self::assertNotNull($payment);
        $payments->capture($payment, null, 'admin');
        $this->em()->flush();
        self::getContainer()->get(OrderWorkflow::class)->ship($order, [], Carrier::Dhl, '00340434161094042557');
        $this->em()->flush();
        $this->consumeAsync();

        $crawler = $client->request('GET', '/konto/bestellungen/'.$order->getNumber());
        $crawler = $client->click($crawler->selectLink('Artikel reklamieren oder zurücksenden')->link());
        $item = $order->getItems()->first();
        self::assertNotFalse($item);
        $client->submit($crawler->filter('main form')->form([
            'quantities['.$item->getId()->toRfc4122().']' => '1',
            'reason' => 'defect',
            'comment' => 'Henkel abgebrochen',
        ]));
        self::assertResponseRedirects('/konto/bestellungen/'.$order->getNumber());

        $return = $this->em()->getRepository(OrderReturn::class)->findOneBy(['type' => OrderReturn::TYPE_RETURN]);
        self::assertInstanceOf(OrderReturn::class, $return);
        self::assertSame('defect: Henkel abgebrochen', $return->getReason());
        self::assertSame(1, $return->getItems()[0]['quantity']);

        $subjects = array_map(static function (SendEmailMessage $m): string {
            $mail = $m->getMessage();
            self::assertInstanceOf(Email::class, $mail);

            return (string) $mail->getSubject();
        }, array_values(array_filter($this->consumeAsync(), static fn (object $m): bool => $m instanceof SendEmailMessage)));
        sort($subjects);
        self::assertSame(['Ihre Retoure zur Bestellung '.$order->getNumber(), 'Retoure angemeldet – Bestellung '.$order->getNumber()], $subjects);
    }

    public function testStorePickup(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        // Existing shops get the (inactive) pickup method with the next update.
        self::getContainer()->get(ShopDefaults::class)->apply();
        $pickup = $this->em()->getRepository(ShippingMethod::class)->findOneBy(['code' => 'pickup']);
        self::assertInstanceOf(ShippingMethod::class, $pickup, 'installed by the shop defaults');
        self::assertFalse($pickup->isActive());
        self::assertSame(Carrier::Pickup, $pickup->getCarrier());
        $pickup->setActive(true);
        $this->em()->flush();

        $this->addToCart($client, 'MUG-CLASSIC');
        $confirmation = $this->checkout($client, 'prepayment', ['checkout[shippingMethod]' => 'pickup']);
        $this->consumeAsync();
        $order = $this->lastOrder();
        self::assertSame('pickup', $order->getShippingMethodCode());
        self::assertSame(0, $order->getShippingTotal()->amount());

        $client->request('GET', $confirmation);
        self::assertSelectorTextContains('main', 'Abholung bei:');
        $settings = self::getContainer()->get(ShopSettingsProvider::class)->get();
        self::assertSelectorTextContains('main', $settings->street);
    }

    public function testDhlClientCreatesShipmentsIncludingPackstation(): void
    {
        self::bootKernel();
        $requests = [];
        $http = new MockHttpClient(static function (string $method, string $url, array $options) use (&$requests): JsonMockResponse {
            $requests[] = ['url' => $url, 'body' => json_decode((string) $options['body'], true)];

            return new JsonMockResponse(['items' => [['shipmentNo' => '00340434161094042557', 'label' => ['b64' => base64_encode('%PDF-1.4 label')]]]], ['http_code' => 200]);
        });
        $dhl = new DhlParcelClient($http, self::getContainer()->get(ShopSettingsProvider::class), 'key', 'user', 'pass', '33333333330102', true);

        $result = $dhl->createShipment('10001', new AddressSnapshot('Gabi', 'Gast', 'Packstation 101', '20095', 'Hamburg', 'DE', null, '12345678'), 'gabi@example.com', 400);

        self::assertSame('00340434161094042557', $result['trackingNumber']);
        self::assertSame('%PDF-1.4 label', $result['label']);
        self::assertStringStartsWith('https://api-sandbox.dhl.com/parcel/de/shipping/v2/orders', $requests[0]['url']);
        $shipment = $requests[0]['body']['shipments'][0];
        self::assertSame('V01PAK', $shipment['product']);
        self::assertSame('00010001', $shipment['refNo']);
        self::assertSame(['name' => 'Gabi Gast', 'lockerID' => '101', 'postNumber' => '12345678', 'postalCode' => '20095', 'city' => 'Hamburg', 'country' => 'DEU'], $shipment['consignee']);

        // Validation errors surface as readable messages.
        $failing = new DhlParcelClient(new MockHttpClient(new JsonMockResponse(['items' => [['validationMessages' => [['validationMessage' => 'Die Postleitzahl ist ungültig.']]]]], ['http_code' => 400])), self::getContainer()->get(ShopSettingsProvider::class), 'key', 'user', 'pass', '33333333330102', true);
        $this->expectExceptionMessage('DHL: Die Postleitzahl ist ungültig.');
        $failing->createShipment('10002', new AddressSnapshot('A', 'B', 'Weg 1', '0000', 'X', 'DE'), null, 400);
    }
}
