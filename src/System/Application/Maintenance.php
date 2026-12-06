<?php

declare(strict_types=1);

namespace App\System\Application;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Maintenance mode = a flag file in the private storage (shared by all app containers).
 */
final readonly class Maintenance
{
    public function __construct(
        #[Autowire('%env(resolve:PRIVATE_STORAGE_DIR)%')]
        private string $privateDir,
    ) {
    }

    public function isEnabled(): bool
    {
        return is_file($this->file());
    }

    public function enable(): void
    {
        if (!is_dir($this->privateDir)) {
            mkdir($this->privateDir, 0o775, true);
        }
        file_put_contents($this->file(), date(\DATE_ATOM));
    }

    public function disable(): void
    {
        if (is_file($this->file())) {
            unlink($this->file());
        }
    }

    private function file(): string
    {
        return rtrim($this->privateDir, '/').'/maintenance.flag';
    }
}
