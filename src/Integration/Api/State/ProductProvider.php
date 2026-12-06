<?php

declare(strict_types=1);

namespace App\Integration\Api\State;

use ApiPlatform\Metadata\CollectionOperationInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\Pagination\Pagination;
use ApiPlatform\State\Pagination\TraversablePaginator;
use ApiPlatform\State\ProviderInterface;
use App\Catalog\Domain\Product;
use App\Catalog\Domain\ProductTranslation;
use App\Catalog\Domain\ProductVariant;
use App\Integration\Api\ProductResource;
use App\Inventory\Application\StockQuery;
use App\Pricing\Application\PriceResolver;
use App\Settings\Application\ShopSettingsProvider;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

/**
 * @implements ProviderInterface<object>
 */
final readonly class ProductProvider implements ProviderInterface
{
    public function __construct(
        private EntityManagerInterface $em,
        private Pagination $pagination,
        private PriceResolver $prices,
        private StockQuery $stock,
        private ShopSettingsProvider $settings,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): ?object
    {
        if (!$operation instanceof CollectionOperationInterface) {
            $id = (string) ($uriVariables['id'] ?? '');
            $product = Uuid::isValid($id) ? $this->em->find(Product::class, Uuid::fromString($id)) : null;

            return $product instanceof Product ? $this->map($product) : null;
        }

        $page = $this->pagination->getPage($context);
        $limit = $this->pagination->getLimit($operation, $context);
        $repository = $this->em->getRepository(Product::class);
        $total = $repository->count([]);
        $products = $repository->findBy([], ['createdAt' => 'ASC'], $limit, ($page - 1) * $limit);

        return new TraversablePaginator(new \ArrayIterator(array_map($this->map(...), $products)), $page, $limit, $total);
    }

    private function map(Product $product): ProductResource
    {
        $variants = array_values($product->getVariants()->toArray());
        $ids = array_map(static fn (ProductVariant $v): Uuid => $v->getId(), $variants);
        $prices = $this->prices->resolve($ids);
        $stock = $this->stock->availableForVariants($ids);

        $resource = new ProductResource();
        $resource->id = $product->getId()->toRfc4122();
        $resource->type = $product->getType()->value;
        $resource->active = $product->isActive();
        foreach ($product->getTranslations() as $translation) {
            \assert($translation instanceof ProductTranslation);
            $resource->names[$translation->getLocale()] = $translation->getName();
            $resource->slugs[$translation->getLocale()] = $translation->getSlug();
        }
        $resource->manufacturer = $product->getManufacturer()?->getName();
        $resource->mainCategory = $product->getMainCategory()?->getName();
        $resource->variants = array_map(function (ProductVariant $v) use ($prices, $stock): array {
            $id = $v->getId()->toRfc4122();

            return [
                'id' => $id,
                'sku' => $v->getSku(),
                'ean' => $v->getEan(),
                'active' => $v->isActive(),
                'price' => ($prices[$id] ?? null) ? $prices[$id]['amount']->amount() : null,
                'compareAtPrice' => ($prices[$id] ?? null) ? $prices[$id]['compareAt']?->amount() : null,
                'currency' => $this->settings->currency(),
                'stock' => \array_key_exists($id, $stock) ? $stock[$id] : 0,
            ];
        }, $variants);
        $resource->updatedAt = $product->getUpdatedAt()->format(\DATE_ATOM);

        return $resource;
    }
}
