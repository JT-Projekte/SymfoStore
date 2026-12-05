<?php

declare(strict_types=1);

namespace App\Catalog\Application;

use App\Catalog\Domain\Product;
use App\Catalog\Domain\ProductFile;
use Doctrine\ORM\EntityManagerInterface;
use League\Flysystem\FilesystemOperator;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\AsciiSlugger;
use Symfony\Component\Uid\Uuid;

/**
 * Public API of the Catalog module for downloadable product files.
 */
final readonly class ProductFiles
{
    public function __construct(
        private EntityManagerInterface $em,
        #[Target('private.storage')]
        private FilesystemOperator $storage,
    ) {
    }

    /**
     * @return list<ProductFile>
     */
    public function filesOf(Uuid $productId): array
    {
        return $this->em->getRepository(ProductFile::class)->findBy(['product' => $productId], ['createdAt' => 'ASC']);
    }

    public function find(string $fileId): ?ProductFile
    {
        return Uuid::isValid($fileId) ? $this->em->find(ProductFile::class, Uuid::fromString($fileId)) : null;
    }

    public function attach(Product $product, File $file): ProductFile
    {
        $name = $file instanceof UploadedFile ? $file->getClientOriginalName() : $file->getFilename();
        return $this->attachContents($product, (string) file_get_contents($file->getPathname()), $name, (string) ($file->getMimeType() ?? 'application/octet-stream'));
    }

    public function attachContents(Product $product, string $contents, string $filename, string $mimeType): ProductFile
    {
        $extension = pathinfo($filename, \PATHINFO_EXTENSION);
        $safe = (new AsciiSlugger())->slug(pathinfo($filename, \PATHINFO_FILENAME))->lower()->truncate(80, '', false).('' !== $extension ? '.'.strtolower($extension) : '');
        $path = \sprintf('downloads/%s/%s-%s', $product->getId()->toRfc4122(), substr(Uuid::v7()->toBase58(), -8), $safe);
        $this->storage->write($path, $contents);

        $file = new ProductFile($product, $path, $safe, \strlen($contents), $mimeType);
        $this->em->persist($file);

        return $file;
    }

    /**
     * @return resource
     */
    public function stream(ProductFile $file)
    {
        return $this->storage->readStream($file->getPath());
    }
}
