<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Catalog\UI\Storefront\CatalogUrlGenerator;
use App\Customer\Domain\Customer;
use App\Customer\Domain\CustomerGroup;
use App\Order\Domain\OrderItem;
use App\Pricing\Domain\Price;
use App\Pricing\Domain\Promotion;
use App\Settings\Application\Demo\DemoDataLoader;
use App\Shared\Domain\Money;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class PricingTest extends WebTestCase
{
    use CheckoutHelperTrait;

    public function testTierPriceAppliesFromTheMinimumQuantity(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $variant = $this->variant('MUG-CLASSIC');
        $this->em()->persist(new Price($variant, Money::ofMinor(1590, 'EUR'), null, 5));
        $this->em()->flush();

        $crawler = $client->request('GET', $this->productPath('MUG-CLASSIC'));
        self::assertSelectorTextContains('main table', 'ab 5 Stück');
        self::assertStringContainsString('15,90', $crawler->filter('main table')->text());

        $this->addToCart($client, 'MUG-CLASSIC', 4);
        $client->request('GET', '/warenkorb');
        self::assertSelectorTextContains('main', '75,60'); // 4 × 18,90
        $this->addToCart($client, 'MUG-CLASSIC', 1);
        $client->request('GET', '/warenkorb');
        self::assertSelectorTextContains('main', '79,50'); // 5 × 15,90
    }

    public function testGroupPricesAreNetForB2bAndNeverPubliclyCached(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $group = $this->em()->getRepository(CustomerGroup::class)->findOneBy(['code' => 'b2b']);
        self::assertInstanceOf(CustomerGroup::class, $group);
        self::assertTrue($group->isDisplayNetPrices());
        $this->em()->persist(new Price($this->variant('MUG-CLASSIC'), Money::ofMinor(1190, 'EUR'), $group));
        $customer = $this->em()->getRepository(Customer::class)->findOneBy(['email' => DemoDataLoader::CUSTOMER_EMAIL]);
        self::assertInstanceOf(Customer::class, $customer);
        $customer->setGroup($group);
        $this->em()->flush();

        // Guests: default gross price, cacheable.
        $client->request('GET', $this->productPath('MUG-CLASSIC'));
        self::assertSelectorTextContains('main', '18,90');
        self::assertSelectorTextContains('main', 'inkl. MwSt.');
        self::assertStringContainsString('public', (string) $client->getResponse()->headers->get('Cache-Control'));

        // B2B customer: group price shown net (11,90 / 1,19 = 10,00), private response.
        $client->loginUser($customer, 'main');
        $client->request('GET', $this->productPath('MUG-CLASSIC'));
        self::assertSelectorTextContains('main', '10,00');
        self::assertSelectorTextContains('main', 'zzgl. MwSt.');
        $cacheControl = (string) $client->getResponse()->headers->get('Cache-Control');
        self::assertStringContainsString('private', $cacheControl);
        self::assertStringNotContainsString('s-maxage', $cacheControl);

        // The cart uses the group price.
        $this->addToCart($client, 'MUG-CLASSIC', 2);
        $this->checkout($client);
        self::assertSame(2380 + $this->lastOrder()->getShippingTotal()->amount(), $this->lastOrder()->getTotal()->amount());
    }

    public function testCategoryPromotionOnlyDiscountsEligibleLines(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $mug = $this->variant('MUG-CLASSIC');
        $category = $mug->getProduct()->getMainCategory();
        self::assertNotNull($category);
        $promotion = new Promotion();
        $promotion->setName('Geschirr-Woche');
        $promotion->setLabel('10 % auf Geschirr');
        $promotion->setValue(1000);
        $promotion->addCategory($category);
        $this->em()->persist($promotion);
        $this->em()->flush();

        $this->addToCart($client, 'MUG-CLASSIC', 2);   // 37,80 → −3,78
        $this->addToCart($client, 'BAG-TOTE');          // 19,90, other category
        $client->request('GET', '/warenkorb');
        self::assertSelectorTextContains('main', '10 % auf Geschirr');
        self::assertSelectorTextContains('main', '3,78');

        $this->checkout($client);
        $order = $this->lastOrder();
        self::assertSame(378, $order->getDiscountTotal()->amount());
        $discounts = [];
        foreach ($order->getItems() as $item) {
            \assert($item instanceof OrderItem);
            $discounts[$item->getSku()] = $item->getDiscount()->amount();
        }
        $discounts += ['BAG-TOTE' => 0];
        ksort($discounts); // item order differs between MySQL and MariaDB
        self::assertSame(['BAG-TOTE' => 0, 'MUG-CLASSIC' => 378], $discounts);
        self::assertSame(5770 - 378 + $order->getShippingTotal()->amount(), $order->getTotal()->amount());
    }

    public function testExpiredOrGroupBoundPromotionsDoNotApply(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $expired = new Promotion();
        $expired->setName('Alt');
        $expired->setLabel('Alt');
        $expired->setEndsAt(new \DateTimeImmutable('-1 day'));
        $b2bOnly = new Promotion();
        $b2bOnly->setName('B2B');
        $b2bOnly->setLabel('Händlerrabatt');
        $b2bOnly->setCustomerGroup($this->em()->getRepository(CustomerGroup::class)->findOneBy(['code' => 'b2b']));
        $this->em()->persist($expired);
        $this->em()->persist($b2bOnly);
        $this->em()->flush();

        $this->addToCart($client, 'BAG-TOTE');
        $client->request('GET', '/warenkorb');
        self::assertSelectorTextNotContains('main', 'Händlerrabatt');
        self::assertSelectorTextNotContains('main', 'Alt');
    }

    public function testCatalogPagesArePubliclyCacheableForGuests(): void
    {
        $client = self::createClient();
        foreach (['/', '/geschirr', $this->productPath('MUG-CLASSIC')] as $path) {
            $client->getCookieJar()->clear();
            $client->request('GET', $path);
            self::assertResponseIsSuccessful($path);
            $cacheControl = (string) $client->getResponse()->headers->get('Cache-Control');
            self::assertStringContainsString('public', $cacheControl, $path.': '.$cacheControl);
            self::assertStringContainsString('s-maxage', $cacheControl, $path);
        }
    }

    private function productPath(string $sku): string
    {
        return self::getContainer()->get(CatalogUrlGenerator::class)->productUrl($this->variant($sku)->getProduct(), 'de');
    }
}
