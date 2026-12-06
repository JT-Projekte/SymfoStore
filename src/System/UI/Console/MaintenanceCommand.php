<?php

declare(strict_types=1);

namespace App\System\UI\Console;

use App\System\Application\Maintenance;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'symfostore:maintenance', description: 'Switches maintenance mode on or off (503 for visitors)')]
final readonly class MaintenanceCommand
{
    public function __construct(private Maintenance $maintenance)
    {
    }

    public function __invoke(SymfonyStyle $io, #[Argument('"on", "off" or "status"')] string $mode = 'status'): int
    {
        match ($mode) {
            'on' => $this->maintenance->enable(),
            'off' => $this->maintenance->disable(),
            'status' => null,
            default => throw new \InvalidArgumentException('Use "on", "off" or "status".'),
        };
        $io->success('Maintenance mode is '.($this->maintenance->isEnabled() ? 'ON' : 'OFF').'.');

        return Command::SUCCESS;
    }
}
