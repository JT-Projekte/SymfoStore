<?php

declare(strict_types=1);

namespace App\Integration\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Catalog\Domain\ProductVariant;
use App\Integration\Api\VariantStock;
use App\Inventory\Application\StockManager;
use App\Inventory\Application\StockQuery;
use Doctrine\ORM\EntityManagerInterface;

/**
 * @implements ProviderInterface<VariantStock>
 */
final readonly class VariantStockProvider implements ProviderInterface
{
    public function __construct(
        private EntityManagerInterface $em,
        private StockQuery $stock,
        private StockManager $stockManager,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): ?VariantStock
    {
        $variant = $this->em->getRepository(ProductVariant::class)->findOneBy(['sku' => (string) ($uriVariables['sku'] ?? '')]);
        if (!$variant instanceof ProductVariant) {
            return null;
        }
        $resource = new VariantStock();
        $resource->sku = $variant->getSku();
        $resource->onHand = $this->stockManager->stockItemFor($variant)->getOnHand();
        $resource->available = $this->stock->availableFor($variant->getId());

        return $resource;
    }
}
