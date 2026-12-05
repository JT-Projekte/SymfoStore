<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Order\Domain\OrderReturn;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Mailer\Messenger\SendEmailMessage;
use Symfony\Component\Mime\Email;

final class WithdrawalTest extends WebTestCase
{
    use AdminTestTrait;

    use CheckoutHelperTrait;

    public function testGuestDeclaresWithdrawalViaButton(): void
    {
        $client = self::createClient();
        $client->disableReboot();

        $this->addToCart($client, 'MUG-CLASSIC', 2);
        $this->checkout($client);
        $this->consumeAsync();
        $order = $this->lastOrder();

        // Statutory withdrawal button in the footer of every page.
        $crawler = $client->request('GET', '/');
        self::assertSame('Vertrag widerrufen', trim($crawler->filter('footer a[href="/widerruf"]')->text()));

        // Wrong email: no hint whether the order exists.
        $crawler = $client->request('GET', '/widerruf');
        self::assertResponseIsSuccessful();
        $client->submit($crawler->filter('main form')->form(['number' => $order->getNumber(), 'email' => 'someone@example.com']));
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('[role="alert"]', 'keine Bestellung gefunden');

        $crawler = $client->request('GET', '/widerruf');
        $client->submit($crawler->filter('main form')->form(['number' => $order->getNumber(), 'email' => 'GAST@example.com']));
        self::assertResponseRedirects('/widerruf/erklaeren');
        $crawler = $client->followRedirect();
        self::assertSelectorTextContains('h1', $order->getNumber());

        $item = $order->getItems()->first();
        self::assertNotFalse($item);
        $form = $crawler->filter('main form')->form();
        $form['quantities['.$item->getId()->toRfc4122().']'] = '1';
        $form['reason'] = 'Gefällt mir nicht';
        $client->submit($form);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'eingegangen');
        self::assertSelectorTextContains('main', '1 × ');

        // Confirmation of receipt to the customer (durable medium) + notification to the merchant.
        $mails = array_values(array_filter($this->consumeAsync(), static fn (object $m): bool => $m instanceof SendEmailMessage));
        $recipients = array_map(static function (SendEmailMessage $m): string {
            $mail = $m->getMessage();
            self::assertInstanceOf(Email::class, $mail);

            return $mail->getTo()[0]->getAddress();
        }, $mails);
        sort($recipients);
        self::assertSame(['gast@example.com', 'shop@example.com'], $recipients);

        $this->em()->clear();
        $return = $this->em()->getRepository(OrderReturn::class)->findOneBy([]);
        self::assertInstanceOf(OrderReturn::class, $return);
        self::assertSame($order->getNumber(), $return->getOrder()->getNumber());
        self::assertSame('guest', $return->getChannel());
        self::assertSame(OrderReturn::STATE_REQUESTED, $return->getState());
        self::assertSame(1, $return->getItems()[0]['quantity']);

        // Back office: list, detail and state change.
        $this->loginAdmin($client);
        $client->request('GET', '/admin/order-return');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', $order->getNumber());
        $crawler = $client->request('GET', '/admin/order-return/'.$return->getId()->toRfc4122());
        self::assertResponseIsSuccessful();
        $client->submit($crawler->filter('form[action$="/state"]')->form(['state' => 'accepted']));
        self::assertResponseRedirects();
        $this->em()->clear();
        $return = $this->em()->find(OrderReturn::class, $return->getId());
        self::assertInstanceOf(OrderReturn::class, $return);
        self::assertSame(OrderReturn::STATE_ACCEPTED, $return->getState());
    }

    public function testExcludedProductsCannotBeWithdrawn(): void
    {
        $client = self::createClient();
        $client->disableReboot();

        $product = $this->variant('MUG-CLASSIC')->getProduct();
        $product->setWithdrawalExcluded(true);
        $this->em()->flush();

        $this->addToCart($client, 'MUG-CLASSIC');
        $this->checkout($client);
        $this->consumeAsync();
        $order = $this->lastOrder();
        $item = $order->getItems()->first();
        self::assertNotFalse($item);
        self::assertTrue($item->isWithdrawalExcluded(), 'The exclusion is copied to the order item.');

        $crawler = $client->request('GET', '/widerruf');
        $client->submit($crawler->filter('main form')->form(['number' => $order->getNumber(), 'email' => 'gast@example.com']));
        $client->followRedirect();
        self::assertSelectorTextContains('main', 'keine Artikel');
    }
}
