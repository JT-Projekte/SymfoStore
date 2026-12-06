<?php

declare(strict_types=1);

use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\Process\Process;

require __DIR__.'/../vendor/autoload.php';

(new Dotenv())->bootEnv(__DIR__.'/../.env');

if ($_SERVER['APP_DEBUG']) {
    umask(0000);
}

/*
 * Prepare the test database once: schema via migrations + demo data.
 * Runs in separate processes so no state leaks into the test kernel.
 * Set SYMFOSTORE_TEST_DB_RESET=1 to force a rebuild.
 */
(static function (): void {
    // Browser tests against an external shop (tests/E2E) need no local database.
    if ('' !== (string) ($_SERVER['PANTHER_EXTERNAL_BASE_URI'] ?? getenv('PANTHER_EXTERNAL_BASE_URI') ?: '')) {
        return;
    }

    $console = static function (string ...$args): Process {
        $process = new Process([\PHP_BINARY, __DIR__.'/../bin/console', ...$args, '--env=test', '--no-interaction'], dirname(__DIR__), null, null, 600);
        $process->run();

        return $process;
    };

    $reset = (bool) ($_SERVER['SYMFOSTORE_TEST_DB_RESET'] ?? false);
    if (!$reset) {
        $check = $console('dbal:run-sql', 'SELECT COUNT(*) AS c FROM product');
        // Rebuild when the demo data is missing or a new migration exists.
        if ($check->isSuccessful() && 1 === preg_match('/^\s*[1-9]\d*\s*$/m', $check->getOutput())
            && $console('doctrine:migrations:up-to-date')->isSuccessful()) {
            return;
        }
    }

    $console('doctrine:database:drop', '--force', '--if-exists');
    foreach ([['doctrine:database:create'], ['doctrine:migrations:migrate'], ['doctrine:fixtures:load']] as $command) {
        $process = $console(...$command);
        if (!$process->isSuccessful()) {
            throw new RuntimeException(sprintf("Test database setup failed at \"%s\":\n%s", $command[0], $process->getErrorOutput().$process->getOutput()));
        }
    }
})();
