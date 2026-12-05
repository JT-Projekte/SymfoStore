<?php

declare(strict_types=1);

namespace App\Catalog\Application;

use App\Catalog\Domain\Media;
use Doctrine\ORM\EntityManagerInterface;
use League\Flysystem\FilesystemOperator;
use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\AsciiSlugger;
use Symfony\Component\Uid\Uuid;

/**
 * Stores uploaded images in the public media storage and creates the Media entity.
 * The caller flushes; variants are generated asynchronously (MediaUploaded event).
 */
final readonly class MediaUploader
{
    public const array ALLOWED_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/avif'];
    public const int MAX_SIZE = 20 * 1024 * 1024;

    public function __construct(
        #[Target('media.storage')]
        private FilesystemOperator $storage,
        private EntityManagerInterface $em,
        private ClockInterface $clock,
    ) {
    }

    public function upload(File $file, ?string $alt = null): Media
    {
        $mimeType = (string) $file->getMimeType();
        if (!\in_array($mimeType, self::ALLOWED_MIME_TYPES, true)) {
            throw new \InvalidArgumentException(\sprintf('Unsupported media type "%s".', $mimeType));
        }
        $size = (int) $file->getSize();
        if ($size > self::MAX_SIZE) {
            throw new \InvalidArgumentException('File is too large.');
        }

        $originalName = $file instanceof UploadedFile ? $file->getClientOriginalName() : $file->getFilename();
        $dimensions = @getimagesize($file->getPathname()) ?: null;

        $path = $this->buildPath($originalName, $mimeType);
        $stream = fopen($file->getPathname(), 'r');
        if (false === $stream) {
            throw new \RuntimeException('Cannot read uploaded file.');
        }
        try {
            $this->storage->writeStream($path, $stream);
        } finally {
            if (\is_resource($stream)) {
                fclose($stream);
            }
        }

        $media = new Media($path, mb_substr($originalName, 0, 255), $mimeType, $size, $dimensions[0] ?? null, $dimensions[1] ?? null);
        $media->setAlt($alt);
        $this->em->persist($media);

        return $media;
    }

    /**
     * Creates a Media from raw image bytes (fixtures, imports).
     */
    public function uploadContents(string $contents, string $filename, ?string $alt = null): Media
    {
        $tmp = tempnam(sys_get_temp_dir(), 'media');
        if (false === $tmp) {
            throw new \RuntimeException('Cannot create temporary file.');
        }
        file_put_contents($tmp, $contents);
        try {
            $file = new File($tmp);
            $media = $this->upload(new UploadedFile($tmp, $filename, $file->getMimeType(), null, true), $alt);
        } finally {
            @unlink($tmp);
        }

        return $media;
    }

    private function buildPath(string $originalName, string $mimeType): string
    {
        $extension = match ($mimeType) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            'image/avif' => 'avif',
            default => 'bin',
        };
        $base = (string) (new AsciiSlugger())->slug(pathinfo($originalName, \PATHINFO_FILENAME))->lower()->truncate(60, '', false);

        return \sprintf('%s/%s-%s.%s', $this->clock->now()->format('Y/m'), substr(Uuid::v7()->toBase58(), -10), '' !== $base ? $base : 'image', $extension);
    }
}
