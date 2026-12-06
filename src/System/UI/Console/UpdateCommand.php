<?php

declare(strict_types=1);

namespace App\System\UI\Console;

use App\Seo\Application\Message\GenerateSitemap;
use App\System\Application\Installer;
use App\System\Application\Maintenance;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Run after uploading a new release (classic hosting). Docker images do this on start.
 * Clear the cache afterwards with `cache:clear` – see docs/updating.md.
 */
#[AsCommand(name: 'symfostore:update', description: 'Applies an update: maintenance mode, migrations, new defaults, sitemap')]
final readonly class UpdateCommand
{
    public function __construct(
        private Installer $installer,
        private Maintenance $maintenance,
        private MessageBusInterface $bus,
    ) {
    }

    public function __invoke(SymfonyStyle $io, #[Option('Do not switch on maintenance mode')] bool $noMaintenance = false): int
    {
        if (!$this->installer->isInstalled()) {
            $io->error('Not installed yet – run symfostore:install or open /install.');

            return Command::FAILURE;
        }
        $wasEnabled = $this->maintenance->isEnabled();
        if (!$noMaintenance) {
            $this->maintenance->enable();
            $io->text('Maintenance mode on.');
        }
        try {
            $io->text($this->installer->migrate());
            $this->bus->dispatch(new GenerateSitemap());
        } catch (\Throwable $e) {
            $io->error($e->getMessage());
            $io->warning('Maintenance mode stays on. Fix the problem, then run "symfostore:maintenance off".');

            return Command::FAILURE;
        }
        if (!$noMaintenance && !$wasEnabled) {
            $this->maintenance->disable();
            $io->text('Maintenance mode off.');
        }
        $io->success('Update complete. Now run "bin/console cache:clear" if you uploaded new files.');

        return Command::SUCCESS;
    }
}
