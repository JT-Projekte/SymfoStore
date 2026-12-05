<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Catalog\Domain\ProductVariant;
use App\Order\Domain\Order;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\ReceivedStamp;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;

/**
 * Kernel-level helpers for shop tests (usable in KernelTestCase and WebTestCase).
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

    private function lastOrder(): Order
    {
        $this->em()->clear();
        $order = $this->em()->getRepository(Order::class)->findOneBy([], ['placedAt' => 'DESC', 'number' => 'DESC']);
        self::assertInstanceOf(Order::class, $order);

        return $order;
    }

    /**
     * Runs all queued async messages (like the worker would), including messages they dispatch.
     * Call it before the next request: the in-memory transport is reset between requests.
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
