<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Catalog\Domain\ProductVariant;
use App\Order\Domain\Order;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\ReceivedStamp;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;

/**
 * Helpers for purchase-flow tests.
 */
trait ShopTestTrait
{
    private function em(): EntityManagerInterface
    {
        return self::getContainer()->get(EntityManagerInterface::class);
    }

    private function variant(string $sku): ProductVariant
    {
        $variant = $this->em()->getRepository(ProductVariant::class)->findOneBy(['sku' => $sku]);
        self::assertInstanceOf(ProductVariant::class, $variant, $sku);

        return $variant;
    }

    private function addToCart(KernelBrowser $client, string $sku, int $quantity = 1): void
    {
        $client->request('POST', '/warenkorb/hinzufuegen', ['variant' => $this->variant($sku)->getId()->toRfc4122(), 'quantity' => $quantity, '_token' => 'csrf-token'], server: ['HTTP_ORIGIN' => 'http://localhost']);
        self::assertResponseRedirects('/warenkorb');
    }

    /**
     * Fills and submits the one-page checkout; returns the redirect target.
     *
     * @param array<string, string> $overrides
     */
    private function checkout(KernelBrowser $client, string $payment = 'prepayment', array $overrides = [], bool $digital = false): string
    {
        $crawler = $client->request('GET', '/kasse');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('button[name="checkout[place]"]', 'Zahlungspflichtig bestellen');

        $form = $crawler->filter('form[name="checkout"]')->form();
        $values = [
            'checkout[billingAddress][firstName]' => 'Gabi',
            'checkout[billingAddress][lastName]' => 'Gast',
            'checkout[billingAddress][street]' => 'Teststraße 1',
            'checkout[billingAddress][postalCode]' => '10115',
            'checkout[billingAddress][city]' => 'Berlin',
            'checkout[billingAddress][countryCode]' => 'DE',
            'checkout[paymentMethod]' => $payment,
            'checkout[acceptTerms]' => '1',
        ] + $overrides;
        if ($form->has('checkout[email]')) {
            $values += ['checkout[email]' => 'gast@example.com'];
        }
        if ($digital) {
            $values['checkout[digitalConsent]'] = '1';
        }
        foreach ($values as $field => $value) {
            if ('1' === $value && $form->has($field) && 'checkbox' === $form->get($field)->getType()) {
                $form[$field]->tick();
            } else {
                $form[$field] = $value;
            }
        }
        $client->submit($form, [], ['HTTP_ORIGIN' => 'http://localhost']);
        self::assertResponseRedirects();

        return (string) $client->getResponse()->headers->get('Location');
    }

    private function lastOrder(): Order
    {
        $this->em()->clear();
        $order = $this->em()->getRepository(Order::class)->findOneBy([], ['placedAt' => 'DESC', 'number' => 'DESC']);
        self::assertInstanceOf(Order::class, $order);

        return $order;
    }

    /**
     * Runs all queued async messages (like the worker would), including messages they dispatch.
     *
     * @return list<object> the handled messages
     */
    private function consumeAsync(): array
    {
        $transport = self::getContainer()->get('messenger.transport.async');
        self::assertInstanceOf(InMemoryTransport::class, $transport);
        $bus = self::getContainer()->get(MessageBusInterface::class);
        $handled = [];
        for ($round = 0; $round < 10; ++$round) {
            $envelopes = iterator_to_array($transport->get());
            if ([] === $envelopes) {
                break;
            }
            foreach ($envelopes as $envelope) {
                $transport->ack($envelope);
                $bus->dispatch($envelope->with(new ReceivedStamp('async')));
                $handled[] = $envelope->getMessage();
            }
        }

        return $handled;
    }
}
