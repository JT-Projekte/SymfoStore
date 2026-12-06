<?php

declare(strict_types=1);

namespace App\System\Application;

use League\Flysystem\FilesystemOperator;
use League\Flysystem\StorageAttributes;
use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\Filesystem\Filesystem;

/**
 * ZIP with database.sql, media/ (product images) and private/ (invoices, downloads),
 * written to the "backup.storage" (local by default, S3-compatible via config).
 */
final readonly class BackupCreator
{
    /** Regenerable or self-referential content of the private storage. */
    private const array SKIP_PRIVATE = ['backups/', 'sitemaps/', 'maintenance.flag'];

    public function __construct(
        private DatabaseDumper $dumper,
        #[Target('media.storage')]
        private FilesystemOperator $media,
        #[Target('private.storage')]
        private FilesystemOperator $private,
        #[Target('backup.storage')]
        private FilesystemOperator $backups,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @return array{name: string, size: int, files: int}
     */
    public function create(bool $withDatabase = true, bool $withFiles = true): array
    {
        $fs = new Filesystem();
        $work = $fs->tempnam(sys_get_temp_dir(), 'symfostore-backup-');
        $fs->remove($work);
        $fs->mkdir($work);
        $zipFile = $work.'.zip';

        try {
            $zip = new \ZipArchive();
            if (true !== $zip->open($zipFile, \ZipArchive::CREATE | \ZipArchive::OVERWRITE)) {
                throw new \RuntimeException('Cannot create '.$zipFile);
            }
            $files = 0;
            if ($withDatabase) {
                $sql = fopen($work.'/database.sql', 'w');
                \assert(false !== $sql);
                $this->dumper->dump($sql);
                fclose($sql);
                $zip->addFile($work.'/database.sql', 'database.sql');
                ++$files;
            }
            if ($withFiles) {
                $files += $this->addStorage($zip, $this->media, 'media', $work, []);
                $files += $this->addStorage($zip, $this->private, 'private', $work, self::SKIP_PRIVATE);
            }
            $zip->addFromString('README.txt', 'SymfoStore backup '.$this->clock->now()->format(\DATE_ATOM)."\nRestore: see docs/backup.md\n");
            $zip->close();

            $name = 'symfostore-'.$this->clock->now()->format('Ymd-His').'.zip';
            $stream = fopen($zipFile, 'r');
            \assert(false !== $stream);
            $this->backups->writeStream($name, $stream);
            if (\is_resource($stream)) {
                fclose($stream);
            }

            return ['name' => $name, 'size' => (int) filesize($zipFile), 'files' => $files];
        } finally {
            $fs->remove([$work, $zipFile]);
        }
    }

    /**
     * Deletes all but the newest $keep backups.
     *
     * @return list<string> deleted names
     */
    public function prune(int $keep): array
    {
        $names = $this->list();
        $deleted = [];
        foreach (\array_slice($names, $keep) as $name) {
            $this->backups->delete($name);
            $deleted[] = $name;
        }

        return $deleted;
    }

    /**
     * @return list<string> newest first
     */
    public function list(): array
    {
        $names = $this->backups->listContents('')
            ->filter(static fn (StorageAttributes $item): bool => $item->isFile() && 1 === preg_match('/^symfostore-\d{8}-\d{6}\.zip$/', basename($item->path())))
            ->map(static fn (StorageAttributes $item): string => $item->path())
            ->toArray();
        rsort($names);

        return $names;
    }

    /**
     * @param list<string> $skip path prefixes
     */
    private function addStorage(\ZipArchive $zip, FilesystemOperator $storage, string $prefix, string $work, array $skip): int
    {
        $count = 0;
        foreach ($storage->listContents('', true) as $item) {
            $path = $item->path();
            if (!$item->isFile() || $this->skipped($path, $skip)) {
                continue;
            }
            // Copy to a temp file: ZipArchive reads added files only on close().
            $target = $work.'/'.$prefix.'/'.$path;
            (new Filesystem())->mkdir(\dirname($target));
            $in = $storage->readStream($path);
            $out = fopen($target, 'w');
            \assert(false !== $out);
            stream_copy_to_stream($in, $out);
            fclose($out);
            if (\is_resource($in)) {
                fclose($in);
            }
            $zip->addFile($target, $prefix.'/'.$path);
            ++$count;
        }

        return $count;
    }

    /**
     * @param list<string> $skip
     */
    private function skipped(string $path, array $skip): bool
    {
        foreach ($skip as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
