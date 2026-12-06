<?php

declare(strict_types=1);

namespace App\Catalog\UI\Component;

use App\Catalog\Domain\BaseUnit;
use App\Catalog\Domain\Product;
use App\Catalog\Domain\ProductVariant;
use App\Catalog\Domain\PropertyValue;
use App\Inventory\Application\StockQuery;
use App\Pricing\Application\BasePrice;
use App\Pricing\Application\LowestPriceQuery;
use App\Pricing\Application\PriceResolver;
use App\Pricing\Application\PricingContext;
use App\Pricing\Application\TaxResolver;
use App\Shared\Domain\Money;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Uid\Uuid;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * Variant selection + price/stock + (from phase 2) add-to-cart on the product page.
 * Works without JavaScript too: the options are links to ?variant=<id>.
 */
#[AsLiveComponent('Catalog:ProductBuyBox', template: 'components/Catalog/ProductBuyBox.html.twig')]
final class ProductBuyBox
{
    use DefaultActionTrait;

    #[LiveProp]
    public string $productId = '';

    /** @var array<string, string> property id => selected value id */
    #[LiveProp(writable: true)]
    public array $selection = [];

    private ?Product $product = null;

    /** @var array<string, array{amount: Money, compareAt: ?Money, tiers: list<array{minQuantity: int, amount: Money}>}>|null */
    private ?array $prices = null;

    /** @var array<string, int|null>|null */
    private ?array $stock = null;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PriceResolver $priceResolver,
        private readonly PricingContext $pricingContext,
        private readonly TaxResolver $taxes,
        private readonly StockQuery $stockQuery,
        private readonly RequestStack $requestStack,
        private readonly LowestPriceQuery $lowestPrices,
    ) {
    }

    public function mount(Product $product, ?string $variantId = null): void
    {
        $this->product = $product;
        $this->productId = $product->getId()->toRfc4122();

        $preselected = null;
        foreach ($this->getVariants() as $variant) {
            if ($variant->getId()->toRfc4122() === $variantId) {
                $preselected = $variant;
                break;
            }
        }
        if (null === $preselected) {
            foreach ($this->getVariants() as $variant) {
                if ($this->isVariantAvailable($variant)) {
                    $preselected = $variant;
                    break;
                }
            }
        }
        $preselected ??= $this->getVariants()[0] ?? null;

        foreach ($preselected?->getOptionValues() ?? [] as $value) {
            $this->selection[$value->getProperty()->getId()->toRfc4122()] = $value->getId()->toRfc4122();
        }
    }

    public function getProduct(): Product
    {
        if (!$this->product instanceof Product) {
            $product = $this->em->find(Product::class, Uuid::fromString($this->productId));
            if (!$product instanceof Product) {
                throw new \RuntimeException('Product not found.');
            }
            $this->product = $product;
        }

        return $this->product;
    }

    /**
     * @return list<ProductVariant>
     */
    public function getVariants(): array
    {
        return array_values($this->getProduct()->getActiveVariants()->toArray());
    }

    /**
     * @return list<array{id: string, name: string, type: string, values: list<array{id: string, label: string, color: string|null, selected: bool, available: bool, variantId: string|null}>}>
     */
    public function getOptionGroups(): array
    {
        $locale = $this->locale();
        $groups = [];
        foreach ($this->getVariants() as $variant) {
            foreach ($variant->getOptionValues() as $value) {
                $property = $value->getProperty();
                $propertyId = $property->getId()->toRfc4122();
                $groups[$propertyId] ??= [
                    'id' => $propertyId,
                    'name' => $property->getName($locale),
                    'type' => $property->getType()->value,
                    'position' => $property->getPosition(),
                    'values' => [],
                ];
                $groups[$propertyId]['values'][$value->getId()->toRfc4122()] = $value;
            }
        }
        uasort($groups, static fn (array $a, array $b): int => $a['position'] <=> $b['position']);

        $result = [];
        foreach ($groups as $propertyId => $group) {
            $values = array_values($group['values']);
            usort($values, static fn (PropertyValue $a, PropertyValue $b): int => $a->getPosition() <=> $b->getPosition());
            $result[] = [
                'id' => $propertyId,
                'name' => $group['name'],
                'type' => $group['type'],
                'values' => array_map(function (PropertyValue $value) use ($propertyId, $locale): array {
                    $candidate = $this->findVariant([$propertyId => $value->getId()->toRfc4122()] + $this->selection);

                    return [
                        'id' => $value->getId()->toRfc4122(),
                        'label' => $value->getValue($locale),
                        'color' => $value->getColorHex(),
                        'selected' => ($this->selection[$propertyId] ?? null) === $value->getId()->toRfc4122(),
                        'available' => $candidate instanceof ProductVariant && $this->isVariantAvailable($candidate),
                        'variantId' => $candidate?->getId()->toRfc4122(),
                    ];
                }, $values),
            ];
        }

        return $result;
    }

    public function getSelectedVariant(): ?ProductVariant
    {
        return $this->findVariant($this->selection);
    }

    /**
     * @return array{amount: Money, compareAt: ?Money, tiers: list<array{minQuantity: int, amount: Money}>}|null
     */
    public function getPrice(): ?array
    {
        $variant = $this->getSelectedVariant();

        return $variant instanceof ProductVariant ? $this->prices()[$variant->getId()->toRfc4122()] ?? null : (null);
    }

    /**
     * Tax rate in basis points (net price display for B2B groups).
     */
    public function getTaxRate(): int
    {
        return $this->taxes->rateFor($this->getProduct()->getTaxClass());
    }

    /**
     * Base price per kg / l / m / m² (PAngV) of the selected variant.
     */
    public function getBasePrice(): ?BasePrice
    {
        $variant = $this->getSelectedVariant();
        $price = $this->getPrice();
        if (!$variant instanceof ProductVariant || null === $price || !$variant->hasBasePrice() || !$variant->getBaseUnit() instanceof BaseUnit || null === $variant->getContentMilli()) {
            return null;
        }

        return BasePrice::calculate($price['amount'], $variant->getBaseUnit(), $variant->getContentMilli());
    }

    /**
     * Lowest price of the last 30 days – shown whenever a compare-at price is displayed (§ 11 PAngV).
     */
    public function getLowestPrice(): ?Money
    {
        $variant = $this->getSelectedVariant();
        $price = $this->getPrice();
        if (!$variant instanceof ProductVariant || null === $price || !$price['compareAt'] instanceof Money) {
            return null;
        }

        return $this->lowestPrices->lowestPrice($variant->getId(), $price['amount']->currency());
    }

    /**
     * null = unlimited (not tracked).
     */
    public function getAvailable(): ?int
    {
        $variant = $this->getSelectedVariant();
        if (!$variant instanceof ProductVariant) {
            return 0;
        }

        $stock = $this->stock();

        return \array_key_exists($variant->getId()->toRfc4122(), $stock) ? $stock[$variant->getId()->toRfc4122()] : 0;
    }

    public function isVariantAvailable(ProductVariant $variant): bool
    {
        $stock = $this->stock();
        $available = \array_key_exists($variant->getId()->toRfc4122(), $stock) ? $stock[$variant->getId()->toRfc4122()] : 0;

        return null === $available || $available > 0;
    }

    /**
     * Finds the variant matching all selected options. Falls back to the first variant
     * matching the most recently changed option when the combination does not exist.
     *
     * @param array<string, string> $selection
     */
    private function findVariant(array $selection): ?ProductVariant
    {
        $variants = $this->getVariants();
        if (1 === \count($variants) && $variants[0]->getOptionValues()->isEmpty()) {
            return $variants[0];
        }

        $wanted = array_values($selection);
        sort($wanted);
        foreach ($variants as $variant) {
            if ($variant->optionKey() === $wanted) {
                return $variant;
            }
        }

        // Partial match: variant containing the first selected value.
        $first = reset($selection);
        foreach ($variants as $variant) {
            if (false !== $first && \in_array($first, $variant->optionKey(), true)) {
                return $variant;
            }
        }

        return null;
    }

    /**
     * @return array<string, array{amount: Money, compareAt: ?Money, tiers: list<array{minQuantity: int, amount: Money}>}>
     */
    private function prices(): array
    {
        return $this->prices ??= $this->priceResolver->resolve(array_map(static fn (ProductVariant $v): Uuid => $v->getId(), $this->getVariants()), $this->pricingContext->groupId());
    }

    /**
     * @return array<string, int|null>
     */
    private function stock(): array
    {
        return $this->stock ??= $this->stockQuery->availableForVariants(array_map(static fn (ProductVariant $v): Uuid => $v->getId(), $this->getVariants()));
    }

    private function locale(): string
    {
        return $this->requestStack->getCurrentRequest()?->getLocale() ?? 'de';
    }
}
