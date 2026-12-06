<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Content\Domain\Page;
use App\Content\Domain\TranslationOverride;
use App\Seo\Application\SitemapGenerator;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Mailer\Messenger\SendEmailMessage;
use Symfony\Component\Mime\Email;
use Symfony\Contracts\Translation\TranslatorInterface;

final class ContentTest extends WebTestCase
{
    use CheckoutHelperTrait;

    public function testBlogPostsAndPages(): void
    {
        $client = self::createClient();
        $this->page(Page::POST, 'de', 'Neue Kaffeesorten', 'neue-kaffeesorten', '<p>Frisch geröstet.</p><script>alert(1)</script>');
        $this->page(Page::POST, 'de', 'Geplant', 'geplant', '<p>Später</p>', new \DateTimeImmutable('+1 week'));
        $this->page(Page::PAGE, 'de', 'Über uns', 'ueber-uns', '<p>Wir sind ein kleines Team.</p>');
        $this->em()->flush();

        $crawler = $client->request('GET', '/blog');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main', 'Neue Kaffeesorten');
        self::assertSelectorTextNotContains('main', 'Geplant', 'scheduled posts stay hidden');
        self::assertStringContainsString('public', (string) $client->getResponse()->headers->get('Cache-Control'));

        $client->click($crawler->selectLink('Neue Kaffeesorten')->link());
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Neue Kaffeesorten');
        self::assertStringNotContainsString('alert(1)', (string) $client->getResponse()->getContent());
        self::assertStringContainsString('"@type":"BlogPosting"', (string) $client->getResponse()->getContent());

        $client->request('GET', '/blog/geplant');
        self::assertResponseStatusCodeSame(404);
        $client->request('GET', '/info/ueber-uns');
        self::assertSelectorTextContains('main', 'kleines Team');
        $client->request('GET', '/en/info/ueber-uns');
        self::assertResponseStatusCodeSame(404, 'pages exist per language');

        self::getContainer()->get(SitemapGenerator::class)->generate();
        $client->request('GET', '/sitemap/sitemap-de-1.xml');
        self::assertStringContainsString('/blog/neue-kaffeesorten</loc>', (string) $client->getResponse()->getContent());
        $client->request('GET', '/sitemap/sitemap-en-1.xml');
        self::assertStringNotContainsString('neue-kaffeesorten', (string) $client->getResponse()->getContent());
    }

    public function testTextOverridesChangeShopAndMailTexts(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $override = new TranslationOverride();
        $override->setTranslationKey('email.order.confirmation.subject');
        $override->setMessage('Danke für Ihren Einkauf – Bestellung {number}');
        $button = new TranslationOverride();
        $button->setTranslationKey('cart.add');
        $button->setMessage('Ab in den Korb');
        $this->em()->persist($override);
        $this->em()->persist($button);
        $this->em()->flush();

        $translator = self::getContainer()->get(TranslatorInterface::class);
        self::assertSame('Ab in den Korb', $translator->trans('cart.add', [], null, 'de'));
        self::assertSame('Add to cart', $translator->trans('cart.add', [], null, 'en'), 'other languages keep the catalogue text');

        $this->addToCart($client, 'MUG-CLASSIC');
        $this->checkout($client);
        $mails = array_values(array_filter($this->consumeAsync(), static fn (object $m): bool => $m instanceof SendEmailMessage));
        $mail = $mails[0]->getMessage();
        self::assertInstanceOf(Email::class, $mail);
        self::assertSame('Danke für Ihren Einkauf – Bestellung '.$this->lastOrder()->getNumber(), $mail->getSubject());

        // Broken ICU syntax never breaks the shop.
        $this->em()->find(TranslationOverride::class, $button->getId())?->setMessage('Ab in {den Korb');
        $this->em()->flush();
        self::assertSame('In den Warenkorb', $translator->trans('cart.add', [], null, 'de'));
    }

    private function page(string $type, string $locale, string $title, string $slug, string $content, ?\DateTimeImmutable $publishedAt = null): void
    {
        $page = new Page();
        $page->setType($type);
        $page->setLocale($locale);
        $page->setTitle($title);
        $page->setSlug($slug);
        $page->setContent($content);
        if ($publishedAt instanceof \DateTimeImmutable) {
            $page->setPublishedAt($publishedAt);
        }
        $this->em()->persist($page);
    }
}
