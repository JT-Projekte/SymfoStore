<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Catalog\Domain\Review;
use App\Catalog\UI\Storefront\CatalogUrlGenerator;
use App\Customer\Domain\Customer;
use App\Customer\Domain\WishlistItem;
use App\Inventory\Application\StockManager;
use App\Inventory\Application\StockNotifications;
use App\Inventory\Domain\StockNotification;
use App\Payment\Application\PaymentProcessor;
use App\Settings\Application\Demo\DemoDataLoader;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Mailer\Messenger\SendEmailMessage;
use Symfony\Component\Mime\Email;

final class CatalogExtrasTest extends WebTestCase
{
    use CheckoutHelperTrait;

    public function testDeliveryTimeAndCrossSelling(): void
    {
        $client = self::createClient();
        $mug = $this->variant('MUG-CLASSIC')->getProduct();
        $bag = $this->variant('BAG-TOTE')->getProduct();

        $client->request('GET', $this->productPath('MUG-CLASSIC'));
        self::assertSelectorTextContains('main', 'Lieferzeit: 1–3 Werktage');
        self::assertSelectorTextContains('#related-title', 'Passend dazu');

        $mug->setDeliveryDaysMin(5);
        $mug->setDeliveryDaysMax(7);
        $mug->addCrossSelling($bag);
        $this->em()->flush();

        $crawler = $client->request('GET', $this->productPath('MUG-CLASSIC'));
        self::assertSelectorTextContains('main', 'Lieferzeit: 5–7 Werktage');
        self::assertStringContainsString('Canvas-Tasche', $crawler->filter('#related-title')->ancestors()->first()->text());

        $client->request('GET', $this->productPath('EB-SHOP'));
        self::assertSelectorTextNotContains('main', 'Lieferzeit');
    }

    public function testWishlistRequiresLoginAndToggles(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $productId = $this->variant('MUG-CLASSIC')->getProduct()->getId()->toRfc4122();
        $post = static fn (): Crawler => $client->request('POST', '/merkzettel/'.$productId, ['_token' => 'csrf-token'], server: ['HTTP_ORIGIN' => 'http://localhost']);

        $post();
        self::assertResponseRedirects('/anmelden');

        $customer = $this->em()->getRepository(Customer::class)->findOneBy(['email' => DemoDataLoader::CUSTOMER_EMAIL]);
        self::assertInstanceOf(Customer::class, $customer);
        $client->loginUser($customer, 'main');
        $post();
        self::assertResponseRedirects($this->productPath('MUG-CLASSIC'));
        $client->request('GET', '/konto/merkzettel');
        self::assertSelectorTextContains('main', 'Keramikbecher');

        $post();
        self::assertCount(0, $this->em()->getRepository(WishlistItem::class)->findBy(['customer' => $customer]));
    }

    public function testBackInStockNotificationWithDoubleOptIn(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $variant = $this->variant('SOCK-WOOL');
        $crawler = $client->request('GET', $this->productPath('SOCK-WOOL'));
        self::assertSelectorTextContains('main', 'Derzeit nicht lieferbar');
        $form = $crawler->filter('form[action="/verfuegbarkeit"]')->form();
        $client->submit($form, ['email' => 'Fan@Example.com'], ['HTTP_ORIGIN' => 'http://localhost']);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main', 'Fan@Example.com');

        $confirmMail = $this->singleMail();
        self::getContainer()->get('twig.mime_body_renderer')->render($confirmMail);
        self::assertSame('fan@example.com', $confirmMail->getTo()[0]->getAddress());
        self::assertSame(1, preg_match('#/verfuegbarkeit/bestaetigen/[a-f0-9]{64}#', (string) $confirmMail->getTextBody(), $m));

        // Not confirmed yet → no notification even when available.
        $notifications = self::getContainer()->get(StockNotifications::class);
        self::getContainer()->get(StockManager::class)->setStock($variant, 3);
        $this->em()->flush();
        self::assertSame(0, $notifications->sendDue());

        $client->request('GET', $m[0]);
        self::assertSelectorTextContains('main', 'benachrichtigen Sie');
        self::assertSame(1, $notifications->sendDue());
        $availableMail = $this->singleMail();
        self::assertStringContainsString('wieder verfügbar', (string) $availableMail->getSubject());
        self::assertCount(0, $this->em()->getRepository(StockNotification::class)->findAll(), 'deleted after notifying');
    }

    public function testOnlyBuyersCanReviewAndReviewsAreModerated(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $customer = $this->em()->getRepository(Customer::class)->findOneBy(['email' => DemoDataLoader::CUSTOMER_EMAIL]);
        self::assertInstanceOf(Customer::class, $customer);
        $client->loginUser($customer, 'main');
        $this->addToCart($client, 'MUG-CLASSIC');
        $this->checkout($client);
        $this->consumeAsync();
        $order = $this->lastOrder();
        $item = $order->getItems()->first();
        self::assertNotFalse($item);
        $itemId = $item->getId()->toRfc4122();

        // Unpaid → no review possible.
        $client->request('GET', '/konto/bestellungen/'.$order->getNumber());
        self::assertSelectorNotExists('a[href*="/konto/bewertung/"]');
        $client->request('GET', '/konto/bewertung/'.$itemId);
        self::assertResponseStatusCodeSame(404);

        // Prepayment received (as confirmed by the merchant in the admin).
        $payments = self::getContainer()->get(PaymentProcessor::class);
        $payment = $payments->latestPayment($order);
        self::assertNotNull($payment);
        $payments->capture($payment, null, 'admin');
        $this->em()->flush();
        $this->consumeAsync();

        $crawler = $client->request('GET', '/konto/bestellungen/'.$order->getNumber());
        $crawler = $client->click($crawler->filter('a[href*="/konto/bewertung/"]')->link());
        $client->submit($crawler->filter('main form')->form(['rating' => '4', 'title' => 'Schöner Becher', 'body' => 'Liegt gut in der Hand und hält den Kaffee warm.']));
        self::assertResponseRedirects('/konto/bestellungen/'.$order->getNumber());

        $review = $this->em()->getRepository(Review::class)->findOneBy(['orderItemId' => $item->getId()]);
        self::assertInstanceOf(Review::class, $review);
        self::assertSame(Review::PENDING, $review->getStatus());
        self::assertSame('Max M.', $review->getAuthorName());

        $client->request('GET', $this->productPath('MUG-CLASSIC'));
        self::assertSelectorTextNotContains('#reviews', 'Schöner Becher');

        // Requests reset the entity manager – reload before changing.
        $review = $this->em()->find(Review::class, $review->getId());
        self::assertInstanceOf(Review::class, $review);
        $review->approve();
        $this->em()->flush();
        $crawler = $client->request('GET', $this->productPath('MUG-CLASSIC'));
        self::assertSelectorTextContains('#reviews', 'Schöner Becher');
        self::assertSelectorTextContains('#reviews', 'Verifizierter Kauf');
        $jsonLd = $crawler->filter('script[type="application/ld+json"]')->each(static fn ($n): array => json_decode($n->text(), true, 512, \JSON_THROW_ON_ERROR));
        $product = array_values(array_filter($jsonLd, static fn (array $d): bool => 'Product' === $d['@type']))[0];
        self::assertSame(4, $product['aggregateRating']['ratingValue'] + 0);
        self::assertSame(1, $product['aggregateRating']['reviewCount']);

        // One review per purchased item.
        $client->request('GET', '/konto/bewertung/'.$itemId);
        self::assertResponseRedirects('/konto/bestellungen/'.$order->getNumber());
    }

    private function singleMail(): Email
    {
        $mails = array_values(array_filter($this->consumeAsync(), static fn (object $m): bool => $m instanceof SendEmailMessage));
        self::assertCount(1, $mails);
        $mail = $mails[0]->getMessage();
        self::assertInstanceOf(Email::class, $mail);

        return $mail;
    }

    private function productPath(string $sku): string
    {
        return self::getContainer()->get(CatalogUrlGenerator::class)->productUrl($this->variant($sku)->getProduct(), 'de');
    }
}
