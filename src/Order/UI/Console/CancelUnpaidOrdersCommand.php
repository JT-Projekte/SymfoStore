<?php

declare(strict_types=1);

namespace App\Order\UI\Console;

use App\Order\Application\CancelUnpaidOrders;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand('symfostore:orders:cancel-unpaid', 'Cancels unpaid orders older than the configured period and releases their stock.')]
final readonly class CancelUnpaidOrdersCommand
{
    public function __construct(private CancelUnpaidOrders $service)
    {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $cancelled = $this->service->run();
        $io->success(\sprintf('%d order(s) cancelled%s', \count($cancelled), [] === $cancelled ? '.' : ': '.implode(', ', $cancelled)));

        return Command::SUCCESS;
    }
}
