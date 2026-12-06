<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Admin\Domain\AdminUser;
use App\Settings\Domain\ShopSettings;
use App\System\Application\BackupCreator;
use App\System\Application\DatabaseConfigurator;
use App\System\Application\Maintenance;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class SystemTest extends WebTestCase
{
    use ShopTestTrait;

    public function testWebInstallerRunsUntilTheFirstAdminExists(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $this->em()->getConnection()->executeStatement('DELETE FROM admin_user');
        self::getContainer()->get('cache.app')->deleteItem('symfostore.installed');

        $client->request('GET', '/kleidung');
        self::assertResponseRedirects('/install');

        $crawler = $client->request('GET', '/install', server: ['HTTP_ACCEPT_LANGUAGE' => 'de']);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Installation');
        self::assertSelectorTextContains('#db-title', 'Datenbank');

        $form = $crawler->filter('form input[name="step"][value="install"]')->closest('form')?->form();
        self::assertNotNull($form);
        $values = [
            'shop_name' => 'Kaffeerösterei Nord', 'company_name' => 'Rösterei Nord GmbH', 'contact_email' => 'info@roesterei.example',
            'admin_name' => 'Ina Haber', 'admin_email' => 'ina@roesterei.example',
            'admin_password' => 'correct horse battery staple', 'admin_password_repeat' => 'something else 123',
        ];
        $client->submit($form, $values);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('[role="alert"]', 'stimmen nicht überein');

        $client->submit($form, ['admin_password_repeat' => $values['admin_password']] + $values);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'abgeschlossen');

        $this->em()->clear();
        $admin = $this->em()->getRepository(AdminUser::class)->findOneBy(['email' => 'ina@roesterei.example']);
        self::assertInstanceOf(AdminUser::class, $admin);
        self::assertContains('ROLE_ADMIN', $admin->getRoles());
        $settings = $this->em()->find(ShopSettings::class, ShopSettings::SINGLETON_ID);
        self::assertInstanceOf(ShopSettings::class, $settings);
        self::assertSame('Kaffeerösterei Nord', $settings->shopName);

        // Once installed, the installer is gone.
        $client->request('GET', '/install');
        self::assertResponseStatusCodeSame(404);
        $client->request('GET', '/kleidung');
        self::assertResponseIsSuccessful();
    }

    public function testMaintenanceModeAnswers503(): void
    {
        $client = self::createClient();
        $maintenance = self::getContainer()->get(Maintenance::class);
        $maintenance->enable();
        try {
            $client->request('GET', '/');
            self::assertResponseStatusCodeSame(503);
            self::assertResponseHeaderSame('Retry-After', '300');
            self::assertSelectorTextContains('h1', 'gleich zurück');
        } finally {
            $maintenance->disable();
        }
        $client->request('GET', '/');
        self::assertResponseIsSuccessful();
    }

    public function testBackupContainsDatabaseAndFiles(): void
    {
        self::bootKernel();
        $backups = self::getContainer()->get(BackupCreator::class);
        $result = $backups->create();
        self::assertMatchesRegularExpression('/^symfostore-\d{8}-\d{6}\.zip$/', $result['name']);

        $path = self::getContainer()->getParameter('kernel.project_dir').'/var/test/private/backups/'.$result['name'];
        $zip = new \ZipArchive();
        self::assertTrue($zip->open($path));
        $sql = (string) $zip->getFromName('database.sql');
        $zip->close();
        self::assertStringContainsString('CREATE TABLE `product`', $sql);
        self::assertStringContainsString('INSERT INTO `product`', $sql);
        self::assertStringNotContainsString('INSERT INTO `messenger_messages`', $sql);
        self::assertMatchesRegularExpression('/0x[0-9a-f]{32}/', $sql, 'binary UUIDs as hex');

        self::assertContains($result['name'], $backups->list());
        unlink($path);
    }

    public function testServerVersionDetection(): void
    {
        self::assertSame('mariadb-10.11.6', DatabaseConfigurator::serverVersion('10.11.6-MariaDB-1:10.11.6+maria~ubu2204'));
        self::assertSame('8.0.36', DatabaseConfigurator::serverVersion('8.0.36'));
    }

    protected function tearDown(): void
    {
        $cache = self::$kernel?->getContainer()->get('cache.app');
        if ($cache instanceof CacheItemPoolInterface) {
            $cache->deleteItem('symfostore.installed');
        }
        parent::tearDown();
    }
}
