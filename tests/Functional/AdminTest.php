<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Admin\Domain\AdminRole;
use App\Catalog\Domain\Product;
use App\Catalog\Domain\ProductVariant;
use App\Pricing\Domain\PriceHistory;
use App\Pricing\Domain\TaxClass;
use App\Settings\Application\Demo\DemoDataLoader;
use App\Settings\Domain\ShopSettings;
use Doctrine\ORM\EntityManagerInterface;
use OTPHP\TOTP;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class AdminTest extends WebTestCase
{
    use AdminTestTrait;

    public function testAnonymousUsersAreSentToLogin(): void
    {
        $client = self::createClient();
        $client->request('GET', '/admin');
        self::assertResponseRedirects('/admin/login');
    }

    public function testTotpEnrolmentIsMandatory(): void
    {
        $client = self::createClient();
        $client->disableReboot();

        $crawler = $client->request('GET', '/admin/login');
        $client->submit($crawler->filter('form')->form(['_username' => DemoDataLoader::ADMIN_EMAIL, '_password' => DemoDataLoader::ADMIN_PASSWORD]));
        self::assertResponseRedirects('/admin');
        $client->followRedirect();
        self::assertResponseRedirects('/admin/2fa-setup');

        $crawler = $client->followRedirect();
        self::assertSelectorExists('img[alt][src^="data:image/svg+xml"]');
        $secret = $crawler->filter('code')->text();
        self::assertNotSame('', $secret);

        // A wrong code keeps 2FA disabled.
        $client->submit($crawler->filter('form')->form(['code' => '000000']));
        self::assertSelectorTextContains('[role="alert"]', 'ungültig');

        $crawler = $client->request('GET', '/admin/2fa-setup');
        $client->submit($crawler->filter('form')->form(['code' => TOTP::createFromSecret($secret)->now()]));
        self::assertResponseRedirects('/admin');
        $client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Produkte');
    }

    public function testAllBackOfficePagesRender(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $this->loginAdmin($client);

        $em = self::getContainer()->get(EntityManagerInterface::class);
        $product = $em->getRepository(Product::class)->findOneBy([]);
        $taxClass = $em->getRepository(TaxClass::class)->findOneBy([]);
        self::assertNotNull($product);
        self::assertNotNull($taxClass);

        foreach ([
            '/admin', '/admin/product', '/admin/product/new', '/admin/product/'.$product->getId().'/edit', '/admin/product/'.$product->getId(),
            '/admin/category', '/admin/category/new', '/admin/property', '/admin/property/new', '/admin/manufacturer', '/admin/media',
            '/admin/media/upload', '/admin/customer', '/admin/customer-group', '/admin/tax-class', '/admin/tax-class/'.$taxClass->getId().'/edit',
            '/admin/admin-user', '/admin/admin-user/new', '/admin/settings',
            '/admin/order', '/admin/coupon', '/admin/coupon/new', '/admin/shipping-method', '/admin/shipping-method/new', '/admin/shipping-zone',
            '/admin/payment-method', '/admin/legal-text', '/admin/legal-text/new-version', '/admin/product-file', '/admin/product-file/upload',
        ] as $url) {
            $client->request('GET', $url);
            self::assertResponseIsSuccessful($url);
        }
    }

    public function testEditingAProductPriceRecordsPriceHistory(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $this->loginAdmin($client);

        $em = self::getContainer()->get(EntityManagerInterface::class);
        $variant = $em->getRepository(ProductVariant::class)->findOneBy(['sku' => 'MUG-CLASSIC']);
        self::assertNotNull($variant);
        $productId = $variant->getProduct()->getId();

        $crawler = $client->request('GET', '/admin/product/'.$productId.'/edit');
        $form = $crawler->filter('form[name="Product"]')->form();
        $form['Product[variants][0][price]'] = '17,50';
        $form['Product[variants][0][stock]'] = '42';
        $client->submit($form);
        self::assertResponseRedirects();

        $em->clear();
        $history = $em->getRepository(PriceHistory::class)->findBy(['variant' => $variant->getId()], ['validFrom' => 'ASC']);
        self::assertCount(2, $history);
        self::assertSame(1750, $history[1]->getAmount()->amount());

        $client->request('GET', '/geschirr/keramikbecher');
        self::assertSelectorTextContains('[data-controller~="live"]', '17,50');
    }

    public function testCreatingAProductWithAVariant(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $this->loginAdmin($client);

        $crawler = $client->request('GET', '/admin/product/new');
        $form = $crawler->filter('form[name="Product"]')->form();
        $values = $form->getPhpValues();
        $values['Product']['translations'] = [['locale' => 'de', 'name' => 'Testprodukt Admin', 'slug' => '', 'shortDescription' => 'Kurz']];
        $values['Product']['variants'] = [['sku' => 'ADMIN-TEST-1', 'price' => '9,99', 'stock' => '5', 'position' => '0', 'active' => '1']];
        $values['Product']['active'] = '1';
        $client->request('POST', $form->getUri(), $values);
        self::assertResponseRedirects();

        $client->request('GET', '/suche', ['q' => 'ADMIN-TEST-1']);
        self::assertSelectorTextContains('main', 'Testprodukt Admin');
        self::assertSelectorTextContains('main', '9,99');
    }

    public function testSettingsCanBeSaved(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $this->loginAdmin($client);

        $crawler = $client->request('GET', '/admin/settings');
        $client->submit($crawler->filter('form[name="shop_settings"]')->form(['shop_settings[shopName]' => 'Mein Testshop']));
        self::assertResponseRedirects('/admin/settings');

        $em = self::getContainer()->get(EntityManagerInterface::class);
        $em->clear();
        self::assertSame('Mein Testshop', $em->find(ShopSettings::class, 1)?->shopName);
    }

    public function testLeastPrivilegeRoles(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $this->loginAdmin($client, [AdminRole::Support]);

        $client->request('GET', '/admin/customer');
        self::assertResponseIsSuccessful();

        foreach (['/admin/settings', '/admin/product', '/admin/admin-user', '/admin/tax-class'] as $url) {
            $client->request('GET', $url);
            self::assertResponseStatusCodeSame(403, $url);
        }
    }
}
