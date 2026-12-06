<?php

declare(strict_types=1);

namespace App\System\UI\Console;

use App\System\Application\BackupCreator;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Helper;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'symfostore:backup', description: 'Backs up database, media and private files into a ZIP (local or S3, see docs/backup.md)')]
final readonly class BackupCommand
{
    public function __construct(private BackupCreator $backups)
    {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option('Number of backups to keep (0 = keep all)')]
        int $keep = 7,
        #[Option('Skip the database dump')]
        bool $noDatabase = false,
        #[Option('Skip media and private files')]
        bool $noFiles = false,
    ): int {
        $result = $this->backups->create(!$noDatabase, !$noFiles);
        $io->success(\sprintf('Backup %s written (%s, %d files).', $result['name'], Helper::formatMemory($result['size']), $result['files']));
        if ($keep > 0) {
            foreach ($this->backups->prune($keep) as $name) {
                $io->text('Deleted old backup '.$name);
            }
        }

        return Command::SUCCESS;
    }
}
