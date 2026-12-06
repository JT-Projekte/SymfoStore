<?php

declare(strict_types=1);

namespace App\Marketing\Application;

use App\Catalog\Application\DeliveryTime;
use App\Catalog\Domain\Product;
use App\Catalog\Domain\ProductVariant;
use App\Catalog\UI\Storefront\CatalogUrlGenerator;
use App\Inventory\Application\StockQuery;
use App\Pricing\Application\BasePrice;
use App\Pricing\Application\PriceResolver;
use App\Shared\Domain\Money;
use Doctrine\ORM\EntityManagerInterface;
use Liip\ImagineBundle\Imagine\Cache\CacheManager;
use Symfony\Component\Uid\Uuid;

/**
 * One row per purchasable variant for price comparison and shopping feeds.
 */
final readonly class ProductFeed
{
    public function __construct(
        private EntityManagerInterface $em,
        private PriceResolver $prices,
        private StockQuery $stock,
        private CatalogUrlGenerator $urls,
        private CacheManager $images,
        private DeliveryTime $deliveryTime,
    ) {
    }

    /**
     * @return \Generator<array{id: string, groupId: string, title: string, description: string, link: string, image: ?string, price: Money, compareAt: ?Money, available: bool, brand: ?string, gtin: ?string, delivery: ?array{min: int, max: int}, basePrice: ?BasePrice, weightGrams: ?int, digital: bool}>
     */
    public function rows(string $locale): \Generator
    {
        $i = 0;
        foreach ($this->em->createQuery('SELECT p FROM '.Product::class.' p WHERE p.active = true')->toIterable() as $product) {
            \assert($product instanceof Product);
            $variants = array_values($product->getActiveVariants()->toArray());
            if ([] === $variants || !$product->isPurchasable()) {
                continue;
            }
            $ids = array_map(static fn (ProductVariant $v): Uuid => $v->getId(), $variants);
            $prices = $this->prices->resolve($ids);
            $stock = $this->stock->availableForVariants($ids);
            $translation = $product->translation($locale);
            $description = $this->plain($translation?->getDescription() ?? $translation?->getShortDescription() ?? $product->getName($locale));
            $productUrl = $this->urls->productUrl($product, $locale, true);
            $cover = $product->getCoverImage();

            foreach ($variants as $variant) {
                $id = $variant->getId()->toRfc4122();
                $price = $prices[$id] ?? null;
                if (null === $price) {
                    continue;
                }
                $available = \array_key_exists($id, $stock) ? $stock[$id] : 0;
                $label = $variant->getOptionLabel($locale);
                $image = $variant->getImage() ?? $cover;
                yield [
                    'id' => $variant->getSku(),
                    'groupId' => $product->getId()->toRfc4122(),
                    'title' => mb_substr($product->getName($locale).('' !== $label ? ' – '.$label : ''), 0, 150),
                    'description' => mb_substr($description, 0, 5000),
                    'link' => $productUrl.(\count($variants) > 1 ? '?variant='.$id : ''),
                    'image' => null !== $image ? $this->images->getBrowserPath($image->getPath(), 'detail_2x') : null,
                    'price' => $price['amount'],
                    'compareAt' => $price['compareAt'],
                    'available' => null === $available || $available > 0,
                    'brand' => $product->getManufacturer()?->getName(),
                    'gtin' => $variant->getEan(),
                    'delivery' => $this->deliveryTime->daysFor($product),
                    'basePrice' => $variant->hasBasePrice() && null !== $variant->getBaseUnit() && null !== $variant->getContentMilli()
                        ? BasePrice::calculate($price['amount'], $variant->getBaseUnit(), $variant->getContentMilli())
                        : null,
                    'weightGrams' => $variant->getWeightGrams(),
                    'digital' => !$product->getType()->requiresShipping(),
                ];
            }
            if (0 === ++$i % 100) {
                $this->em->clear();
            }
        }
    }

    private function plain(string $html): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) preg_replace('/<[^>]+>/', ' $0', $html)), \ENT_QUOTES | \ENT_HTML5, 'UTF-8')));
    }
}
