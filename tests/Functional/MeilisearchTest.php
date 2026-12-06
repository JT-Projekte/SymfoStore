<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Catalog\Application\Query\ProductCard;
use App\Catalog\Application\Query\ProductListingCriteria;
use App\Catalog\Application\Query\ProductListingQuery;
use App\Catalog\Infrastructure\Search\ConfiguredProductSearch;
use App\Catalog\Infrastructure\Search\MeilisearchClient;
use App\Catalog\Infrastructure\Search\MeilisearchProductSearch;
use App\Catalog\Infrastructure\Search\MysqlProductSearch;
use App\Catalog\Infrastructure\Search\ProductIndexer;
use App\Settings\Application\ShopSettingsProvider;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;

final class MeilisearchTest extends KernelTestCase
{
    use ShopTestTrait;

    public function testRankedHitsAreTurnedIntoProductCards(): void
    {
        self::bootKernel();
        $mug = $this->variant('MUG-CLASSIC')->getProduct()->getId()->toRfc4122();
        $bag = $this->variant('BAG-TOTE')->getProduct()->getId()->toRfc4122();
        $requests = [];
        $http = new MockHttpClient(static function (string $method, string $url, array $options) use (&$requests, $mug, $bag): JsonMockResponse {
            $requests[] = [$method, $url, $options['body'] ?? null];

            return new JsonMockResponse(['hits' => [['id' => $bag], ['id' => $mug]], 'estimatedTotalHits' => 2]);
        });
        $search = $this->search($http);

        $result = $search->search('tasse', new ProductListingCriteria('de'));

        self::assertSame(2, $result->total);
        self::assertSame(['Canvas-Tasche', 'Keramikbecher'], array_map(static fn (ProductCard $c): string => $c->name, $result->items), 'Meilisearch ranking is kept');
        self::assertSame('POST', $requests[0][0]);
        self::assertStringEndsWith('/indexes/symfostore_products_de/search', $requests[0][1]);
        self::assertStringContainsString('"q":"tasse"', (string) $requests[0][2]);
    }

    public function testFallsBackToMysqlWhenMeilisearchIsDownOrFiltersAreUsed(): void
    {
        self::bootKernel();
        /** @var \ArrayObject<int, bool> $calls */
        $calls = new \ArrayObject();
        $http = new MockHttpClient(static function () use ($calls): MockResponse {
            $calls->append(true);

            throw new TransportException('Connection refused');
        });
        $search = $this->search($http);

        $result = $search->search('Keramikbecher', new ProductListingCriteria('de'));
        self::assertCount(1, $calls);
        self::assertContains('Keramikbecher', array_map(static fn (ProductCard $c): string => $c->name, $result->items));

        $filtered = new ProductListingCriteria('de');
        $filtered->sort = 'price_asc';
        $search->search('Keramikbecher', $filtered);
        self::assertCount(1, $calls, 'sorted/filtered searches go to MySQL directly');
    }

    public function testIndexerSendsSearchableDocuments(): void
    {
        self::bootKernel();
        $bodies = [];
        $http = new MockHttpClient(static function (string $method, string $url, array $options) use (&$bodies): JsonMockResponse {
            $bodies[$url] = json_decode((string) ($options['body'] ?? 'null'), true);

            return new JsonMockResponse(['taskUid' => 1]);
        });
        $container = self::getContainer();
        $indexer = new ProductIndexer($this->client($http), $container->get(EntityManagerInterface::class), $container->get(ShopSettingsProvider::class));

        $indexer->index([$this->variant('MUG-CLASSIC')->getProduct()->getId()->toRfc4122()]);

        $de = $bodies['http://meili.test/indexes/symfostore_products_de/documents?primaryKey=id'][0] ?? null;
        self::assertIsArray($de);
        self::assertSame('Keramikbecher', $de['name']);
        self::assertContains('MUG-CLASSIC', $de['skus']);
        self::assertSame('Ceramic mug', $bodies['http://meili.test/indexes/symfostore_products_en/documents?primaryKey=id'][0]['name'] ?? null);
    }

    private function client(MockHttpClient $http): MeilisearchClient
    {
        return new MeilisearchClient($http, 'http://meili.test', 'key', 'symfostore');
    }

    private function search(MockHttpClient $http): ConfiguredProductSearch
    {
        $container = self::getContainer();
        $client = $this->client($http);
        $listing = $container->get(ProductListingQuery::class);

        return new ConfiguredProductSearch($client, new MeilisearchProductSearch($client, $listing), new MysqlProductSearch($listing), new NullLogger());
    }
}
