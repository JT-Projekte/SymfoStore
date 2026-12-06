<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Integration\Application\Message\DeliverWebhook;
use App\Integration\Domain\ApiToken;
use App\Integration\Domain\WebhookEndpoint;
use App\Integration\Infrastructure\Messenger\DeliverWebhookHandler;
use App\Payment\Application\PaymentProcessor;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\ReceivedStamp;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;

final class IntegrationTest extends WebTestCase
{
    use CheckoutHelperTrait;

    public function testApiRequiresAValidToken(): void
    {
        $client = self::createClient();
        $client->request('GET', '/api/products', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(401);
        $client->request('GET', '/api/products', server: ['HTTP_ACCEPT' => 'application/json', 'HTTP_AUTHORIZATION' => 'Bearer sfs_invalid']);
        self::assertResponseStatusCodeSame(401);
    }

    public function testReadTokenListsProductsAndOrdersButCannotWrite(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $token = $this->token(ApiToken::READ);

        $data = $this->json($client, 'GET', '/api/products?itemsPerPage=200', $token);
        $skus = array_merge(...array_map(static fn (array $p): array => array_column($p['variants'], 'sku'), $data));
        self::assertContains('MUG-CLASSIC', $skus);
        $mug = array_values(array_filter($data, static fn (array $p): bool => \in_array('MUG-CLASSIC', array_column($p['variants'], 'sku'), true)))[0];
        self::assertSame('Keramikbecher', $mug['names']['de']);
        self::assertSame(1890, $mug['variants'][0]['price']);

        $this->addToCart($client, 'MUG-CLASSIC');
        $this->checkout($client);
        $this->consumeAsync();
        $number = $this->lastOrder()->getNumber();
        $orders = $this->json($client, 'GET', '/api/orders?state=new', $token);
        self::assertContains($number, array_column($orders, 'number'));
        $order = $this->json($client, 'GET', '/api/orders/'.$number, $token);
        self::assertSame('MUG-CLASSIC', $order['items'][0]['sku']);

        $client->request('PUT', '/api/variants/MUG-CLASSIC/stock', server: $this->headers($token), content: '{"onHand": 5}');
        self::assertResponseStatusCodeSame(403);
    }

    public function testWriteTokenUpdatesStockAndReportsShipments(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $token = $this->token(ApiToken::WRITE);

        $stock = $this->json($client, 'PUT', '/api/variants/BAG-TOTE/stock', $token, ['onHand' => 7]);
        self::assertSame(7, $stock['onHand']);
        self::assertSame(7, $stock['available']);

        $this->addToCart($client, 'BAG-TOTE');
        $this->checkout($client);
        $this->consumeAsync();
        $number = $this->lastOrder()->getNumber();
        self::assertSame(6, $this->json($client, 'GET', '/api/variants/BAG-TOTE/stock', $token)['available'], 'reservation of the open order');

        // Unpaid prepayment orders cannot be shipped.
        $client->request('POST', '/api/orders/'.$number.'/shipments', server: $this->headers($token), content: '{"carrier": "dhl"}');
        self::assertResponseStatusCodeSame(422);
        $payments = self::getContainer()->get(PaymentProcessor::class);
        $payment = $payments->latestPayment($this->lastOrder());
        self::assertNotNull($payment);
        $payments->capture($payment, null, 'admin');
        $this->em()->flush();
        $this->consumeAsync();

        $shipment = $this->json($client, 'POST', '/api/orders/'.$number.'/shipments', $token, ['carrier' => 'dhl', 'trackingNumber' => '00340434161094042557']);
        self::assertResponseStatusCodeSame(201);
        self::assertNotEmpty($shipment['id']);
        self::assertSame('shipped', $this->json($client, 'GET', '/api/orders/'.$number, $token)['shippingState']);

        $client->request('POST', '/api/orders/'.$number.'/shipments', server: $this->headers($token), content: '{"carrier": "pigeon"}');
        self::assertResponseStatusCodeSame(422);
    }

    public function testWebhooksAreSignedAndRetriedOnFailure(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $endpoint = new WebhookEndpoint();
        $endpoint->setUrl('https://erp.example.com/hooks/symfostore');
        $endpoint->setEvents(['order.placed']);
        $this->em()->persist($endpoint);
        $this->em()->flush();

        $this->addToCart($client, 'MUG-CLASSIC');
        $this->checkout($client);
        $deliveries = $this->runAsyncCollectingWebhooks();
        self::assertCount(1, $deliveries);
        self::assertSame('order.placed', $deliveries[0]->event);

        $requests = [];
        $http = new MockHttpClient(static function (string $method, string $url, array $options) use (&$requests): MockResponse {
            $requests[] = $options;

            return new MockResponse('', ['http_code' => 1 === \count($requests) ? 500 : 204]);
        });
        $handler = new DeliverWebhookHandler(self::getContainer()->get(EntityManagerInterface::class), $http, self::getContainer()->get(ClockInterface::class));

        try {
            $handler($deliveries[0]);
            self::fail('a failed delivery must throw so Messenger retries it');
        } catch (\RuntimeException $e) {
            self::assertStringContainsString('HTTP 500', $e->getMessage());
        }
        $handler($deliveries[0]);

        $headers = implode("\n", $requests[1]['headers']);
        $body = $requests[1]['body'];
        self::assertStringContainsString('X-SymfoStore-Event: order.placed', $headers);
        self::assertStringContainsString('X-SymfoStore-Signature: sha256='.hash_hmac('sha256', $body, $endpoint->getSecret()), $headers);
        $payload = json_decode($body, true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame($this->lastOrder()->getNumber(), $payload['data']['number']);
        $endpoint = $this->em()->find(WebhookEndpoint::class, $endpoint->getId());
        self::assertSame(204, $endpoint?->getLastStatus());
    }

    private function token(string $scope): string
    {
        $token = new ApiToken();
        $token->setName('ERP');
        $token->setScope($scope);
        $this->em()->persist($token);
        $this->em()->flush();

        return (string) $token->getPlainToken();
    }

    /**
     * @return array<string, string>
     */
    private function headers(string $token): array
    {
        return ['HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'application/json', 'HTTP_AUTHORIZATION' => 'Bearer '.$token];
    }

    /**
     * @param array<string, mixed>|null $body
     *
     * @return array<int|string, mixed>
     */
    private function json(KernelBrowser $client, string $method, string $uri, string $token, ?array $body = null): array
    {
        $client->request($method, $uri, server: $this->headers($token), content: null === $body ? null : json_encode($body, \JSON_THROW_ON_ERROR));
        self::assertLessThan(300, $client->getResponse()->getStatusCode(), (string) $client->getResponse()->getContent());

        return json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
    }

    /**
     * Like consumeAsync(), but webhook deliveries are collected instead of sent.
     *
     * @return list<DeliverWebhook>
     */
    private function runAsyncCollectingWebhooks(): array
    {
        $transport = self::getContainer()->get('messenger.transport.async');
        self::assertInstanceOf(InMemoryTransport::class, $transport);
        $bus = self::getContainer()->get(MessageBusInterface::class);
        $deliveries = [];
        for ($round = 0; $round < 10; ++$round) {
            $envelopes = iterator_to_array($transport->get());
            if ([] === $envelopes) {
                break;
            }
            foreach ($envelopes as $envelope) {
                $transport->ack($envelope);
                $message = $envelope->getMessage();
                if ($message instanceof DeliverWebhook) {
                    $deliveries[] = $message;
                    continue;
                }
                $bus->dispatch($envelope->with(new ReceivedStamp('async')));
            }
        }

        return $deliveries;
    }
}
