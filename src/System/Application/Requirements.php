<?php

declare(strict_types=1);

namespace App\System\Application;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Server requirements, shown by the web and CLI installer.
 */
final readonly class Requirements
{
    public const string MIN_PHP = '8.3.0';
    private const array EXTENSIONS = ['intl', 'pdo_mysql', 'mbstring', 'ctype', 'iconv', 'dom', 'sodium', 'zip', 'fileinfo'];

    public function __construct(
        #[Autowire('%kernel.project_dir%')]
        private string $projectDir,
        #[Autowire('%env(resolve:PRIVATE_STORAGE_DIR)%')]
        private string $privateDir,
    ) {
    }

    /**
     * @return list<array{label: string, ok: bool, hint: string}>
     */
    public function check(): array
    {
        $checks = [[
            'label' => 'PHP '.self::MIN_PHP.'+',
            'ok' => version_compare(\PHP_VERSION, self::MIN_PHP, '>='),
            'hint' => 'Installed: PHP '.\PHP_VERSION,
        ]];
        foreach (self::EXTENSIONS as $extension) {
            $checks[] = ['label' => 'PHP extension '.$extension, 'ok' => \extension_loaded($extension), 'hint' => 'Enable "'.$extension.'" in php.ini'];
        }
        $checks[] = ['label' => 'PHP extension gd or imagick', 'ok' => \extension_loaded('gd') || \extension_loaded('imagick'), 'hint' => 'Needed for image variants'];

        $memory = $this->bytes(\ini_get('memory_limit'));
        $checks[] = ['label' => 'memory_limit ≥ 256M', 'ok' => $memory < 0 || $memory >= 256 * 1024 * 1024, 'hint' => 'Current: '.\ini_get('memory_limit')];

        foreach (['var' => $this->projectDir.'/var', 'public/media' => $this->projectDir.'/public/media', 'private storage' => $this->privateDir] as $label => $dir) {
            if (!is_dir($dir)) {
                @mkdir($dir, 0o775, true);
            }
            $checks[] = ['label' => 'Writable: '.$label, 'ok' => is_dir($dir) && is_writable($dir), 'hint' => $dir];
        }

        return $checks;
    }

    /**
     * @param list<array{label: string, ok: bool, hint: string}>|null $checks
     */
    public function allMet(?array $checks = null): bool
    {
        foreach ($checks ?? $this->check() as $check) {
            if (!$check['ok']) {
                return false;
            }
        }

        return true;
    }

    private function bytes(string $value): int
    {
        $value = trim($value);
        if ('' === $value || '-1' === $value) {
            return -1;
        }
        $number = (int) $value;

        return match (strtolower($value[\strlen($value) - 1])) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }
}
