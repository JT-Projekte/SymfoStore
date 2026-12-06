<?php

declare(strict_types=1);

namespace App\System\Application;

use Doctrine\DBAL\DriverManager;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Web installer step for classic hosting: tests MySQL/MariaDB credentials and writes
 * DATABASE_URL (and a generated APP_SECRET) to .env.local.
 */
final readonly class DatabaseConfigurator
{
    public function __construct(
        #[Autowire('%kernel.project_dir%')]
        private string $projectDir,
    ) {
    }

    public function canWrite(): bool
    {
        $file = $this->envFile();

        return !is_file($this->projectDir.'/.env.local.php') && (is_file($file) ? is_writable($file) : is_writable($this->projectDir));
    }

    /**
     * @return string DATABASE_URL
     *
     * @throws \RuntimeException when the connection fails
     */
    public function test(string $host, int $port, string $name, string $user, string $password): string
    {
        try {
            $connection = DriverManager::getConnection([
                'driver' => 'pdo_mysql', 'host' => $host, 'port' => $port, 'user' => $user, 'password' => $password, 'charset' => 'utf8mb4',
            ]);
            $version = (string) $connection->fetchOne('SELECT VERSION()');
            $connection->executeStatement('CREATE DATABASE IF NOT EXISTS `'.str_replace('`', '', $name).'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            $connection->close();
        } catch (\Throwable $e) {
            throw new \RuntimeException($e->getMessage(), 0, $e);
        }

        return \sprintf(
            'mysql://%s:%s@%s:%d/%s?serverVersion=%s&charset=utf8mb4',
            rawurlencode($user),
            rawurlencode($password),
            $host,
            $port,
            rawurlencode($name),
            self::serverVersion($version),
        );
    }

    public function write(string $databaseUrl): void
    {
        $file = $this->envFile();
        $content = is_file($file) ? (string) file_get_contents($file) : "# Written by the SymfoStore installer.\n";
        $content = (string) preg_replace('/^DATABASE_URL=.*$\n?/m', '', $content);
        $content = rtrim($content)."\nDATABASE_URL=\"".$databaseUrl."\"\n";
        if (1 !== preg_match('/^APP_SECRET=\S+/m', $content)) {
            $content = (string) preg_replace('/^APP_SECRET=.*$\n?/m', '', $content);
            $content .= 'APP_SECRET='.bin2hex(random_bytes(16))."\n";
        }
        if (1 !== preg_match('/^APP_ENV=/m', $content)) {
            $content .= "APP_ENV=prod\n";
        }
        file_put_contents($file, $content, \LOCK_EX);
    }

    /**
     * "10.11.6-MariaDB-1:10.11.6+maria~ubu2204" → "mariadb-10.11.6", "8.0.36" → "8.0.36".
     */
    public static function serverVersion(string $version): string
    {
        preg_match('/^(\d+\.\d+\.\d+)/', $version, $m);
        $number = $m[1] ?? '8.0.0';

        return false !== stripos($version, 'mariadb') ? 'mariadb-'.$number : $number;
    }

    private function envFile(): string
    {
        return $this->projectDir.'/.env.local';
    }
}
