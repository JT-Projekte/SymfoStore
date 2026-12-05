<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Customer\Domain\Customer;
use App\Inventory\Domain\StockItem;
use App\Order\Domain\Invoice;
use App\Order\Domain\OrderHistoryEntry;
use App\Payment\Domain\Payment;
use App\Payment\Domain\PaymentWebhookEvent;
use App\Payment\Infrastructure\Gateway\TestGateway;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Field\ChoiceFormField;
use Symfony\Component\Mailer\Messenger\SendEmailMessage;
use Symfony\Component\Mime\Email;

final class CheckoutTest extends WebTestCase
{
    use AdminTestTrait;

    use CheckoutHelperTrait;

    public function testCartAddUpdateAndCoupon(): void
    {
        $client = self::createClient();
        $client->disableReboot();

        $this->addToCart($client, 'MUG-CLASSIC', 2);
        $crawler = $client->followRedirect();
        self::assertSelectorTextContains('main', 'Keramikbecher');
        self::assertSelectorTextContains('aside', '37,80');
        self::assertSelectorTextContains('aside', '4,90', 'DHL below the free shipping threshold');

        // Mini cart frame
        $client->request('GET', '/de/_cart/mini');
        self::assertSelectorTextContains('a', '2');

        // Quantity change
        $form = $crawler->filter('main form[action*="/warenkorb/position/"]')->first()->form(['quantity' => '3']);
        $client->submit($form, [], ['HTTP_ORIGIN' => 'http://localhost']);
        $crawler = $client->followRedirect();
        self::assertSelectorTextContains('aside', '56,70');
        self::assertSelectorTextContains('aside', 'kostenlos', 'free shipping from 50 €');

        // Coupon: 10 % off
        $client->submit($crawler->filter('form[action="/warenkorb/gutschein"]')->form(['code' => 'willkommen10']), [], ['HTTP_ORIGIN' => 'http://localhost']);
        $client->followRedirect();
        self::assertSelectorTextContains('aside', '−5,67');
        self::assertSelectorTextContains('aside', '51,03');

        // Remove the coupon, then try an invalid one
        $client->request('POST', '/warenkorb/gutschein', ['remove' => '1', '_token' => 'csrf-token'], server: ['HTTP_ORIGIN' => 'http://localhost']);
        $crawler = $client->followRedirect();
        $client->submit($crawler->filter('form[action="/warenkorb/gutschein"]')->form(['code' => 'GIBTSNICHT']), [], ['HTTP_ORIGIN' => 'http://localhost']);
        $client->followRedirect();
        self::assertSelectorTextContains('main', 'ungültig');
    }

    public function testCannotAddMoreThanAvailable(): void
    {
        $client = self::createClient();
        $client->request('POST', '/warenkorb/hinzufuegen', ['variant' => $this->variant('HAT-FISHER')->getId()->toRfc4122(), 'quantity' => 5, '_token' => 'csrf-token'], server: ['HTTP_ORIGIN' => 'http://localhost']);
        $client->followRedirect();
        self::assertSelectorTextContains('main', 'Nur noch 2 Stück');
    }

    public function testPrepaymentOrderWithInvoiceShipmentAndRefund(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $stockBefore = $this->em()->getRepository(StockItem::class)->findOneBy(['variant' => $this->variant('MUG-CLASSIC')])?->getAvailable();

        $this->addToCart($client, 'MUG-CLASSIC', 2);
        $location = $this->checkout($client, 'prepayment');
        self::assertMatchesRegularExpression('#/bestellung/[a-f0-9]{48}$#', $location);

        // Confirmation mail (rendered in the worker) carries withdrawal policy + model form.
        // The in-memory queue is reset on the next request, so it is processed right away.
        $messages = $this->consumeAsync();
        $mails = array_values(array_filter($messages, static fn (object $m): bool => $m instanceof SendEmailMessage));
        self::assertCount(1, $mails);
        $mail = $mails[0]->getMessage();
        self::assertInstanceOf(Email::class, $mail);
        self::assertGreaterThanOrEqual(2, \count($mail->getAttachments()));

        $order = $this->lastOrder();
        self::assertSame('new', $order->getState());
        self::assertSame('open', $order->getPaymentState());
        self::assertSame(4270, $order->getTotal()->amount());
        self::assertSame(682, $order->getTaxTotal()->amount());
        self::assertSame('Teststraße 1', $order->getBillingAddress()->street);
        self::assertNotEmpty($order->getAcceptedLegalTexts());
        self::assertSame($stockBefore - 2, $this->em()->getRepository(StockItem::class)->findOneBy(['variant' => $this->variant('MUG-CLASSIC')])?->getAvailable(), 'stock reserved');

        $client->request('GET', $location);
        self::assertSelectorTextContains('main', 'Vielen Dank');
        self::assertSelectorTextContains('main', 'DE89370400440532013000');

        // Admin confirms the bank transfer → paid → processing, invoice issued async
        $this->loginAdmin($client);
        $crawler = $client->request('GET', '/admin/order/'.$order->getId());
        self::assertResponseIsSuccessful();
        $client->submit($crawler->filter('form[action$="/confirm-payment"]')->form());
        $this->consumeAsync();
        $client->followRedirect();
        self::assertSelectorTextContains('body', 'bestätigt');

        $order = $this->lastOrder();
        self::assertSame('processing', $order->getState());
        self::assertSame('paid', $order->getPaymentState());
        $invoice = $this->em()->getRepository(Invoice::class)->findOneBy(['order' => $order]);
        self::assertInstanceOf(Invoice::class, $invoice);
        self::assertMatchesRegularExpression('/^RE-\d{4}-\d{5}$/', $invoice->getNumber());

        // Partial shipment, then the rest
        $crawler = $client->request('GET', '/admin/order/'.$order->getId());
        $firstItem = $order->getItems()->first();
        self::assertNotFalse($firstItem);
        $itemId = $firstItem->getId()->toRfc4122();
        $client->submit($crawler->filter('form[action$="/ship"]')->form(['quantities['.$itemId.']' => '1', 'tracking' => '00340434000001']));
        $crawler = $client->followRedirect();
        self::assertSame('partially_shipped', $this->lastOrder()->getShippingState());
        $client->submit($crawler->filter('form[action$="/ship"]')->form(['quantities['.$itemId.']' => '1']));
        $crawler = $client->followRedirect();
        $order = $this->lastOrder();
        self::assertSame('shipped', $order->getState());
        self::assertSame('shipped', $order->getShippingState());

        // Partial refund → credit note
        $client->submit($crawler->filter('form[action$="/refund"]')->form(['amount' => '10,00', 'reason' => 'Kulanz']));
        $client->followRedirect();
        $order = $this->lastOrder();
        self::assertSame('partially_refunded', $order->getPaymentState());
        self::assertSame(1000, $order->getRefundedTotal()->amount());
        self::assertSelectorTextContains('body', 'GS-');
    }

    public function testOnlinePaymentIsConfirmedByWebhookOnlyOnce(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $this->addToCart($client, 'BAG-TOTE');
        $location = $this->checkout($client, 'test');
        self::assertStringContainsString('/zahlung/test/', $location);

        $order = $this->lastOrder();
        $client->request('GET', '/bestellung/'.$order->getAccessToken());
        self::assertSelectorTextContains('main', 'Zahlung');

        /** @var TestGateway $gateway */
        $gateway = self::getContainer()->get(TestGateway::class);
        $payment = $this->em()->getRepository(Payment::class)->findOneBy(['order' => $order]);
        self::assertNotNull($payment);
        $payload = json_encode(['id' => 'evt_once', 'type' => 'payment.succeeded', 'payment' => $payment->getId()->toRfc4122()], \JSON_THROW_ON_ERROR);

        // Invalid signature is rejected
        $client->request('POST', '/payment/webhook/test', server: ['HTTP_X_TEST_SIGNATURE' => 'forged', 'CONTENT_TYPE' => 'application/json'], content: $payload);
        self::assertResponseStatusCodeSame(400);
        self::assertSame('open', $this->lastOrder()->getPaymentState());

        // Valid webhook – delivered twice
        for ($i = 0; $i < 2; ++$i) {
            $client->request('POST', '/payment/webhook/test', server: ['HTTP_X_TEST_SIGNATURE' => $gateway->sign($payload), 'CONTENT_TYPE' => 'application/json'], content: $payload);
            self::assertResponseIsSuccessful();
        }

        $order = $this->lastOrder();
        self::assertSame('paid', $order->getPaymentState());
        self::assertSame('processing', $order->getState());
        self::assertCount(1, $this->em()->getRepository(PaymentWebhookEvent::class)->findBy(['externalEventId' => 'evt_once']));
        $captures = array_filter($order->getHistory()->toArray(), static fn (OrderHistoryEntry $e): bool => 'history.payment_captured' === $e->getMessage());
        self::assertCount(1, $captures);
    }

    public function testFailedPaymentCancelsOrderAndReleasesStock(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $stock = fn (): int => (int) $this->em()->getRepository(StockItem::class)->findOneBy(['variant' => $this->variant('CANDLE-FIG')])?->getAvailable();
        $before = $stock();

        $this->addToCart($client, 'CANDLE-FIG', 3);
        $location = $this->checkout($client, 'test');
        $this->em()->clear();
        self::assertSame($before - 3, $stock());

        $crawler = $client->request('GET', $location);
        $client->submit($crawler->filter('button[value="failure"]')->form(), [], ['HTTP_ORIGIN' => 'http://localhost']);
        self::assertResponseRedirects();

        $order = $this->lastOrder();
        self::assertSame('cancelled', $order->getState());
        self::assertSame('failed', $order->getPaymentState());
        self::assertSame($before, $stock());
    }

    public function testDigitalOrderIsDeliveredImmediatelyAndDownloadable(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $client->loginUser($this->em()->getRepository(Customer::class)->findOneBy(['email' => 'kunde@example.com']) ?? throw new \LogicException(), 'main');

        $this->addToCart($client, 'EB-SHOP');
        $client->request('GET', '/kasse');
        self::assertSelectorExists('input[name="checkout[digitalConsent]"]');
        self::assertSelectorTextContains('main', 'Digitale Lieferung');

        // Without consent the order is refused
        $crawler = $client->request('GET', '/kasse');
        $form = $crawler->filter('form[name="checkout"]')->form();
        $form['checkout[paymentMethod]'] = 'test';
        $terms = $form->get('checkout[acceptTerms]');
        self::assertInstanceOf(ChoiceFormField::class, $terms);
        $terms->tick();
        $client->submit($form, [], ['HTTP_ORIGIN' => 'http://localhost']);
        self::assertResponseRedirects('/kasse');

        $location = $this->checkout($client, 'test', [], true);
        $order = $this->lastOrder();
        self::assertNotNull($order->getDigitalContentConsentAt());

        $crawler = $client->request('GET', $location);
        $client->submit($crawler->filter('button[value="success"]')->form(), [], ['HTTP_ORIGIN' => 'http://localhost']);
        $order = $this->lastOrder();
        self::assertSame('completed', $order->getState(), 'digital-only orders complete on payment');
        self::assertSame('delivered', $order->getShippingState());

        $crawler = $client->request('GET', '/konto/bestellungen/'.$order->getNumber());
        self::assertResponseIsSuccessful();
        $link = $crawler->filter('a[href*="/konto/download/"]')->first()->attr('href');
        $client->request('GET', (string) $link);
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'application/pdf');
    }

    public function testCheckoutValidatesRequiredFields(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $this->addToCart($client, 'MUG-CLASSIC');
        $crawler = $client->request('GET', '/kasse');
        $client->submit($crawler->filter('form[name="checkout"]')->form(), [], ['HTTP_ORIGIN' => 'http://localhost']);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorExists('[aria-invalid="true"]');
    }
}
