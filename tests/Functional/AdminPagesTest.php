<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Integration\Domain\ApiToken;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Every back-office list (and create form, where creating is allowed) renders.
 */
final class AdminPagesTest extends WebTestCase
{
    use AdminTestTrait;

    use ShopTestTrait;

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function pages(): iterable
    {
        foreach (['promotion', 'license-key', 'review', 'newsletter-subscriber', 'page', 'translation-override', 'api-token', 'webhook-endpoint', 'redirect', 'not-found-log', 'audit-log', 'order-return'] as $crud) {
            $creatable = !\in_array($crud, ['license-key', 'review', 'newsletter-subscriber', 'not-found-log', 'audit-log', 'order-return'], true);
            yield $crud => [$crud, $creatable];
        }
    }

    #[DataProvider('pages')]
    public function testListAndCreateFormRender(string $crud, bool $creatable): void
    {
        $client = self::createClient();
        $this->loginAdmin($client);
        $client->request('GET', '/admin/'.$crud);
        self::assertResponseIsSuccessful($crud);
        if ($creatable) {
            $client->request('GET', '/admin/'.$crud.'/new');
            self::assertResponseIsSuccessful($crud.' new');
        }
    }

    public function testApiTokenIsShownOnceAndOnlyTheHashIsStored(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $this->loginAdmin($client);
        $crawler = $client->request('GET', '/admin/api-token/new');
        $client->submit($crawler->filter('form[name="ApiToken"]')->form(['ApiToken[name]' => 'Warenwirtschaft', 'ApiToken[scope]' => 'write']));
        $crawler = $client->followRedirect();
        self::assertSame(1, preg_match('/sfs_[0-9a-f]{48}/', $crawler->filter('body')->text(), $m));

        $token = $this->em()->getRepository(ApiToken::class)->findOneBy(['name' => 'Warenwirtschaft']);
        self::assertInstanceOf(ApiToken::class, $token);
        self::assertSame(ApiToken::hash($m[0]), (new \ReflectionProperty(ApiToken::class, 'tokenHash'))->getValue($token));
        self::assertSame($token->getPrefix(), substr($m[0], 0, 12));

        $client->request('GET', '/api/orders', server: ['HTTP_AUTHORIZATION' => 'Bearer '.$m[0], 'HTTP_ACCEPT' => 'application/json']);
        self::assertResponseIsSuccessful();
    }
}
