<?php

declare(strict_types=1);

namespace App\Inventory\Application;

use App\Catalog\Domain\ProductVariant;
use App\Inventory\Domain\StockItem;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Write side of the Inventory module. The caller flushes.
 */
final readonly class StockManager
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function stockItemFor(ProductVariant $variant): StockItem
    {
        foreach ($this->em->getUnitOfWork()->getScheduledEntityInsertions() as $entity) {
            if ($entity instanceof StockItem && $entity->getVariant() === $variant) {
                return $entity;
            }
        }

        $item = $this->em->getRepository(StockItem::class)->findOneBy(['variant' => $variant]);
        if (null === $item) {
            $item = new StockItem($variant, 0, $variant->getProduct()->getType()->requiresShipping());
            $this->em->persist($item);
        }

        return $item;
    }

    public function setStock(ProductVariant $variant, int $onHand, ?bool $tracked = null): StockItem
    {
        $item = $this->stockItemFor($variant);
        if (null !== $tracked) {
            $item->setTracked($tracked);
        }
        $item->setOnHand($onHand);

        return $item;
    }
}
