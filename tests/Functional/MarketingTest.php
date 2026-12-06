<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Marketing\Application\Message\SyncNewsletterSubscriber;
use App\Marketing\Domain\NewsletterSubscriber;
use App\Marketing\Infrastructure\Newsletter\BrevoProvider;
use App\Marketing\Infrastructure\Newsletter\MailchimpProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\Mailer\Messenger\SendEmailMessage;
use Symfony\Component\Mime\Email;

final class MarketingTest extends WebTestCase
{
    use ShopTestTrait;

    public function testNewsletterDoubleOptInWithConsentRecordAndUnsubscribe(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $crawler = $client->request('GET', '/');
        $form = $crawler->filter('footer form[action="/newsletter"]')->form();
        $client->submit($form, ['email' => 'leser@example.com'], ['HTTP_ORIGIN' => 'http://localhost', 'REMOTE_ADDR' => '203.0.113.9']);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main', 'leser@example.com');

        $messages = $this->consumeAsync();
        $mails = array_values(array_filter($messages, static fn (object $m): bool => $m instanceof SendEmailMessage));
        self::assertCount(1, $mails);
        $mail = $mails[0]->getMessage();
        self::assertInstanceOf(Email::class, $mail);
        self::getContainer()->get('twig.mime_body_renderer')->render($mail);
        self::assertSame(1, preg_match('#/newsletter/bestaetigen/[a-f0-9]{64}#', (string) $mail->getTextBody(), $m));

        $subscriber = $this->em()->getRepository(NewsletterSubscriber::class)->findOneBy(['email' => 'leser@example.com']);
        self::assertInstanceOf(NewsletterSubscriber::class, $subscriber);
        self::assertSame(NewsletterSubscriber::PENDING, $subscriber->getStatus());
        self::assertStringContainsString('jederzeit widerrufen', $subscriber->getConsentText());
        self::assertSame('footer', $subscriber->getSource());

        $client->request('GET', $m[0], server: ['REMOTE_ADDR' => '203.0.113.9']);
        self::assertSelectorTextContains('main', 'bestätigt');
        $synced = array_filter($this->consumeAsync(), static fn (object $o): bool => $o instanceof SyncNewsletterSubscriber);
        self::assertCount(1, $synced, 'confirmed subscribers are synchronised to the newsletter tool');

        $this->em()->clear();
        $subscriber = $this->em()->getRepository(NewsletterSubscriber::class)->findOneBy(['email' => 'leser@example.com']);
        self::assertInstanceOf(NewsletterSubscriber::class, $subscriber);
        self::assertTrue($subscriber->isConfirmed());
        self::assertSame('203.0.113.0', $subscriber->getConfirmationIp());

        // A second click on the link does nothing.
        $client->request('GET', $m[0]);
        self::assertResponseStatusCodeSame(404);

        // Unsubscribe: GET only asks (mail scanners), POST unsubscribes.
        $client->request('GET', '/newsletter/abmelden/'.$subscriber->getToken());
        self::assertSelectorExists('main form button');
        $this->em()->clear();
        self::assertTrue($this->em()->getRepository(NewsletterSubscriber::class)->findOneBy(['email' => 'leser@example.com'])?->isConfirmed());
        $client->request('POST', '/newsletter/abmelden/'.$subscriber->getToken());
        self::assertSelectorTextContains('main', 'abgemeldet');
        $this->em()->clear();
        self::assertSame(NewsletterSubscriber::UNSUBSCRIBED, $this->em()->getRepository(NewsletterSubscriber::class)->findOneBy(['email' => 'leser@example.com'])?->getStatus());
    }

    public function testProvidersCallTheirApis(): void
    {
        $calls = [];
        $http = new MockHttpClient(static function (string $method, string $url, array $options) use (&$calls): JsonMockResponse {
            $calls[] = $method.' '.$url;

            return new JsonMockResponse(['id' => 1], ['http_code' => 201]);
        });

        (new BrevoProvider($http, 'key', 7))->subscribe('a@example.com', 'de');
        (new MailchimpProvider($http, 'abc-us21', 'list1'))->subscribe('A@Example.com', 'de');

        self::assertSame('POST https://api.brevo.com/v3/contacts', $calls[0]);
        self::assertSame('PUT https://us21.api.mailchimp.com/3.0/lists/list1/members/'.md5('a@example.com'), $calls[1]);
    }

    public function testGoogleAndIdealoFeeds(): void
    {
        $client = self::createClient();
        $client->request('GET', '/feeds/google-de.xml');
        self::assertResponseIsSuccessful();
        $xml = simplexml_load_string($client->getInternalResponse()->getContent());
        self::assertNotFalse($xml);
        $items = $xml->channel->item;
        self::assertGreaterThan(10, \count($items));
        $mug = null;
        foreach ($items as $item) {
            if ('MUG-CLASSIC' === (string) $item->children('g', true)->id) {
                $mug = $item;
            }
        }
        self::assertNotNull($mug);
        self::assertSame('18.90 EUR', (string) $mug->children('g', true)->price);
        self::assertSame('in_stock', (string) $mug->children('g', true)->availability);
        self::assertStringStartsWith('http://localhost/', (string) $mug->link);

        $client->request('GET', '/feeds/idealo.csv');
        self::assertResponseIsSuccessful();
        $csv = $client->getInternalResponse()->getContent();
        self::assertStringStartsWith('sku;title;price', $csv);
        self::assertStringContainsString('MUG-CLASSIC;Keramikbecher;18.90', $csv);

        $client->request('GET', '/feeds/google-xx.xml');
        self::assertResponseStatusCodeSame(404);
    }
}
