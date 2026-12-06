<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Order\Domain\LicenseKey;
use App\Order\Domain\OrderHistoryEntry;
use App\Settings\Domain\ShopSettings;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Mailer\Messenger\SendEmailMessage;
use Symfony\Component\Mime\Email;

final class DigitalGoodsTest extends WebTestCase
{
    use AdminTestTrait;

    use CheckoutHelperTrait;

    public function testGuestGetsExpiringSignedLinksWithDownloadLimit(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $settings = $this->em()->find(ShopSettings::class, ShopSettings::SINGLETON_ID);
        self::assertInstanceOf(ShopSettings::class, $settings);
        $settings->downloadLimit = 1;
        $this->em()->flush();

        $confirmation = $this->buyEbook($client);

        $crawler = $client->request('GET', $confirmation);
        $link = (string) $crawler->filter('main a[href*="/download/"]')->first()->attr('href');
        self::assertStringContainsString('_expiration=', $link);
        self::assertStringContainsString('_hash=', $link);

        // Tampered link → refused.
        $client->request('GET', str_replace('_hash=', '_hash=x', $link));
        self::assertResponseStatusCodeSame(410);

        $client->request('GET', $link);
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'application/pdf');

        // Limit reached (1 download per item).
        $client->request('GET', $link);
        self::assertResponseStatusCodeSame(410);
        self::assertSelectorTextContains('main', 'Download-Limit');
    }

    public function testLicenseKeysAreImportedAndAssignedOnPayment(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $product = $this->variant('EB-SHOP')->getProduct();

        $this->loginAdmin($client);
        $crawler = $client->request('GET', '/admin/license-key/import');
        self::assertResponseIsSuccessful();
        $form = $crawler->filter('form[name="form"]')->form();
        $client->submit($form, ['form[product]' => $product->getId()->toRfc4122(), 'form[codes]' => "AAAA-1111\nBBBB-2222\n\nAAAA-1111\n"]);
        self::assertResponseRedirects();
        self::assertCount(2, $this->em()->getRepository(LicenseKey::class)->findBy(['productId' => $product->getId()]));
        $client->request('GET', '/admin/logout');
        $client->getCookieJar()->clear();

        $confirmation = $this->buyEbook($client);
        $mails = array_values(array_filter($this->consumeAsync(), static fn (object $m): bool => $m instanceof SendEmailMessage));

        $client->request('GET', $confirmation);
        self::assertSelectorTextContains('main code', 'AAAA-1111', 'oldest key first');

        $paymentMail = array_values(array_filter($mails, static function (SendEmailMessage $m): bool {
            $mail = $m->getMessage();

            return $mail instanceof Email && str_contains((string) $mail->getSubject(), 'Zahlung');
        }));
        self::assertNotEmpty($paymentMail);
        $mail = $paymentMail[0]->getMessage();
        self::assertInstanceOf(Email::class, $mail);
        // The transport renders a clone – render the queued message here.
        self::getContainer()->get('twig.mime_body_renderer')->render($mail);
        self::assertStringContainsString('AAAA-1111', (string) $mail->getHtmlBody());
        self::assertStringContainsString('/download/', (string) $mail->getHtmlBody());

        $this->em()->clear();
        $free = $this->em()->getRepository(LicenseKey::class)->findBy(['productId' => $product->getId(), 'orderItemId' => null]);
        self::assertCount(1, $free);
        self::assertSame('BBBB-2222', $free[0]->getCode());
    }

    public function testMissingKeysAreReportedOnTheOrder(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $product = $this->variant('EB-SHOP')->getProduct();
        $this->em()->persist(new LicenseKey($product->getId(), 'ONLY-ONE'));
        $this->em()->flush();

        $this->addToCart($client, 'EB-SHOP', 2);
        $this->payWithTestGateway($client);

        $order = $this->lastOrder();
        $notes = array_filter($order->getHistory()->toArray(), static fn (OrderHistoryEntry $e): bool => 'history.license_keys_missing' === $e->getMessage());
        self::assertCount(1, $notes);
    }

    private function buyEbook(KernelBrowser $client): string
    {
        $this->addToCart($client, 'EB-SHOP');

        return $this->payWithTestGateway($client);
    }

    /**
     * @return string URL of the order confirmation page
     */
    private function payWithTestGateway(KernelBrowser $client): string
    {
        $location = $this->checkout($client, 'test', [], true);
        $crawler = $client->request('GET', $location);
        $client->submit($crawler->filter('button[value="success"]')->form(), [], ['HTTP_ORIGIN' => 'http://localhost']);
        self::assertTrue($this->lastOrder()->isPaid());

        return '/bestellung/'.$this->lastOrder()->getAccessToken();
    }
}
