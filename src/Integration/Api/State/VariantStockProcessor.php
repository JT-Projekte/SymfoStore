<?php

declare(strict_types=1);

namespace App\Integration\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Catalog\Domain\ProductVariant;
use App\Integration\Api\VariantStock;
use App\Inventory\Application\StockManager;
use App\Inventory\Application\StockQuery;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @implements ProcessorInterface<VariantStock, VariantStock>
 */
final readonly class VariantStockProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $em,
        private StockManager $stockManager,
        private StockQuery $stock,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): VariantStock
    {
        \assert($data instanceof VariantStock);
        // PUT replaces the resource with the request body – the SKU comes from the URL.
        $data->sku = (string) ($uriVariables['sku'] ?? '');
        $variant = $this->em->getRepository(ProductVariant::class)->findOneBy(['sku' => $data->sku]);
        if (!$variant instanceof ProductVariant) {
            throw new NotFoundHttpException('Variant not found.');
        }
        $this->stockManager->setStock($variant, (int) $data->onHand);
        $this->em->flush();
        $data->available = $this->stock->availableFor($variant->getId());

        return $data;
    }
}
