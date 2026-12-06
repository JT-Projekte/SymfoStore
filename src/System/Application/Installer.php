<?php

declare(strict_types=1);

namespace App\System\Application;

use App\Admin\Domain\AdminRole;
use App\Admin\Domain\AdminUser;
use App\Settings\Application\Demo\DemoDataLoader;
use App\Settings\Application\ShopDefaults;
use App\Settings\Application\ShopSettingsProvider;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Shared by the web installer (/install), `symfostore:install` and `symfostore:update`:
 * migrations, shop defaults (taxes, shipping, payment, legal texts), settings and the
 * first admin. Installed = at least one admin user exists.
 */
final readonly class Installer
{
    private const string CACHE_KEY = 'symfostore.installed';

    public function __construct(
        private KernelInterface $kernel,
        private Connection $connection,
        private EntityManagerInterface $em,
        private ShopDefaults $defaults,
        private ShopSettingsProvider $settings,
        private DemoDataLoader $demo,
        private UserPasswordHasherInterface $hasher,
        private CacheItemPoolInterface $cacheApp,
    ) {
    }

    public function isDatabaseReachable(): bool
    {
        try {
            $this->connection->executeQuery('SELECT 1');

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    public function isInstalled(): bool
    {
        $item = $this->cacheApp->getItem(self::CACHE_KEY);
        if ($item->isHit()) {
            return true;
        }
        try {
            $installed = (int) $this->connection->fetchOne('SELECT COUNT(*) FROM admin_user') > 0;
        } catch (\Throwable) {
            return false;
        }
        if ($installed) {
            $this->cacheApp->save($item->set(true));
        }

        return $installed;
    }

    /**
     * Runs pending migrations and installs missing defaults (idempotent).
     */
    public function migrate(): string
    {
        $output = new BufferedOutput();
        $application = new Application($this->kernel);
        $application->setAutoExit(false);
        $code = $application->run(new ArrayInput([
            'command' => 'doctrine:migrations:migrate',
            '--no-interaction' => true,
            '--allow-no-migration' => true,
        ]), $output);
        if (0 !== $code) {
            throw new \RuntimeException('Database migration failed: '.$output->fetch());
        }
        $this->defaults->apply($this->settings->get()->smallBusiness);

        return $output->fetch();
    }

    /**
     * @param callable(string): void|null $progress
     */
    public function install(InstallData $data, ?callable $progress = null): AdminUser
    {
        $progress ??= static function (string $message): void {};
        if ($this->isInstalled()) {
            throw new \LogicException('SymfoStore is already installed.');
        }

        $progress('Database schema');
        $this->migrate();

        if ($data->demoData) {
            $progress('Demo data');
            $this->demo->load(false, $progress);
        }

        $progress('Settings');
        $settings = $this->settings->getForUpdate();
        $settings->shopName = $data->shopName;
        $settings->companyName = $data->companyName;
        $settings->contactEmail = $data->contactEmail;
        $settings->mailSenderName = $data->shopName;
        $settings->smallBusiness = $data->smallBusiness;
        $this->defaults->apply($data->smallBusiness);

        $progress('Administrator');
        $admin = new AdminUser($data->adminEmail, $data->adminName, [AdminRole::Admin]);
        $admin->setPassword($this->hasher->hashPassword($admin, $data->adminPassword));
        $this->em->persist($admin);
        $this->em->flush();

        return $admin;
    }
}
