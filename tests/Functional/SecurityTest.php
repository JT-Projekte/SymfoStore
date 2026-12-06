<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Admin\Domain\AdminRole;
use App\Admin\Domain\AuditLogEntry;
use App\Catalog\Domain\Manufacturer;
use App\Catalog\Domain\ProductTranslation;
use App\Catalog\UI\Storefront\CatalogUrlGenerator;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class SecurityTest extends WebTestCase
{
    use AdminTestTrait;

    use CheckoutHelperTrait;

    public function testStorefrontSendsNonceBasedCspAndSecurityHeaders(): void
    {
        $client = self::createClient();
        $crawler = $client->request('GET', '/');
        self::assertResponseIsSuccessful();

        $csp = (string) $client->getResponse()->headers->get('Content-Security-Policy');
        self::assertMatchesRegularExpression("/script-src 'self' 'nonce-([A-Za-z0-9_-]+)'/", $csp);
        self::assertStringNotContainsString("'unsafe-inline' 'nonce", $csp);
        self::assertStringContainsString("frame-ancestors 'none'", $csp);
        self::assertStringContainsString("object-src 'none'", $csp);
        self::assertSame(1, preg_match("/'nonce-([A-Za-z0-9_-]+)'/", $csp, $m));
        self::assertSame($m[1], $crawler->filter('script[type="importmap"]')->attr('nonce'), 'importmap carries the nonce');
        self::assertSame($m[1], $crawler->filter('meta[name="csp-nonce"]')->attr('content'));

        self::assertResponseHeaderSame('X-Content-Type-Options', 'nosniff');
        self::assertResponseHeaderSame('X-Frame-Options', 'DENY');
        self::assertResponseHeaderSame('Referrer-Policy', 'strict-origin-when-cross-origin');
        self::assertResponseHasHeader('Permissions-Policy');
    }

    public function testCustomerInputIsEscapedOnTheOrderPages(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $this->addToCart($client, 'BAG-TOTE');
        $confirmation = $this->checkout($client, 'prepayment', ['checkout[billingAddress][street]' => '<img src=x onerror=alert(1)> 5']);
        $this->consumeAsync();

        $client->request('GET', $confirmation);
        self::assertResponseIsSuccessful();
        $html = (string) $client->getResponse()->getContent();
        self::assertStringNotContainsString('<img src=x onerror', $html);
        self::assertStringContainsString('&lt;img src=x onerror=alert(1)&gt; 5', $html);

        $this->loginAdmin($client);
        $client->request('GET', '/admin/order/'.$this->lastOrder()->getId()->toRfc4122());
        self::assertResponseIsSuccessful();
        self::assertStringNotContainsString('<img src=x onerror', (string) $client->getResponse()->getContent());
        self::assertStringContainsString("script-src 'self' 'unsafe-inline'", (string) $client->getResponse()->headers->get('Content-Security-Policy'), 'EasyAdmin needs inline scripts');
    }

    public function testRichTextIsSanitized(): void
    {
        $client = self::createClient();
        $product = $this->variant('MUG-CLASSIC')->getProduct();
        $translation = $product->translation('de');
        self::assertInstanceOf(ProductTranslation::class, $translation);
        $translation->setDescription('<p onclick="steal()">Gut <strong>und</strong> günstig</p><script>alert(1)</script><a href="javascript:alert(1)">x</a>');
        $this->em()->flush();

        $client->request('GET', self::getContainer()->get(CatalogUrlGenerator::class)->productUrl($product, 'de'));
        self::assertResponseIsSuccessful();
        $html = (string) $client->getResponse()->getContent();
        self::assertStringContainsString('<p>Gut <strong>und</strong> günstig</p>', $html);
        self::assertStringNotContainsString('alert(1)', $html);
        self::assertStringNotContainsString('steal()', $html);
    }

    public function testAdminChangesAreAudited(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $admin = $this->loginAdmin($client);
        $manufacturer = $this->em()->getRepository(Manufacturer::class)->findOneBy([]);
        self::assertInstanceOf(Manufacturer::class, $manufacturer);
        $id = $manufacturer->getId()->toRfc4122();

        $crawler = $client->request('GET', '/admin/manufacturer/'.$id.'/edit');
        self::assertResponseIsSuccessful();
        $client->submit($crawler->filter('form[name="Manufacturer"]')->form(['Manufacturer[name]' => 'Neuer Name GmbH']));
        self::assertResponseRedirects();

        $entry = $this->em()->getRepository(AuditLogEntry::class)->findOneBy(['entityType' => 'Manufacturer', 'entityId' => $id]);
        self::assertInstanceOf(AuditLogEntry::class, $entry);
        self::assertSame($admin->getEmail(), $entry->getActor());
        self::assertSame(AuditLogEntry::UPDATE, $entry->getAction());
        self::assertSame('Neuer Name GmbH', $entry->getChanges()['name'][1]);

        $client->request('GET', '/admin/audit-log');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Neuer Name GmbH');
        $client->request('GET', '/admin/audit-log/'.$entry->getId()->toRfc4122());
        self::assertResponseIsSuccessful();
    }

    public function testAuditLogIsAdminOnlyAndMasksSecrets(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $this->loginAdmin($client, [AdminRole::Support]);
        $client->request('GET', '/admin/audit-log');
        self::assertResponseStatusCodeSame(403);

        // The TOTP secret set during enrolment never appears in clear text.
        foreach ($this->em()->getRepository(AuditLogEntry::class)->findAll() as $entry) {
            foreach ($entry->getChanges() as $field => [$old, $new]) {
                if (false !== stripos((string) $field, 'secret')) {
                    self::assertContains($new, ['***', null]);
                }
            }
        }
    }
}
