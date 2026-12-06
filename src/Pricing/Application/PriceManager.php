<?php

declare(strict_types=1);

namespace App\Pricing\Application;

use App\Catalog\Domain\ProductVariant;
use App\Customer\Domain\CustomerGroup;
use App\Pricing\Domain\Price;
use App\Shared\Domain\Money;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Write side of the Pricing module. The caller flushes.
 */
final readonly class PriceManager
{
    public function __construct(
        private EntityManagerInterface $em,
        private PriceQuery $prices,
    ) {
    }

    public function setDefaultPrice(ProductVariant $variant, Money $gross, ?Money $compareAt = null): Price
    {
        $price = $this->prices->defaultPriceFor($variant);
        if (!$price instanceof Price) {
            $price = new Price($variant, $gross);
            $this->em->persist($price);
        } else {
            $price->changeAmount($gross);
        }
        $price->setCompareAtAmount($compareAt);

        return $price;
    }

    /**
     * Customer-group and tier prices of a variant (everything except the default price).
     *
     * @return list<array{customerGroup: ?CustomerGroup, minQuantity: int, amount: Money}>
     */
    public function additionalPrices(ProductVariant $variant): array
    {
        /** @var list<Price> $prices */
        $prices = $this->em->getRepository(Price::class)->findBy(['variant' => $variant], ['minQuantity' => 'ASC']);

        return array_values(array_map(
            static fn (Price $p): array => ['customerGroup' => $p->getCustomerGroup(), 'minQuantity' => $p->getMinQuantity(), 'amount' => $p->getAmount()],
            array_filter($prices, static fn (Price $p): bool => !$p->isDefault()),
        ));
    }

    /**
     * Replaces the customer-group and tier prices of a variant.
     *
     * @param list<array{customerGroup: ?CustomerGroup, minQuantity: int, amount: Money}> $rows
     */
    public function replaceAdditionalPrices(ProductVariant $variant, array $rows): void
    {
        foreach ($this->em->getRepository(Price::class)->findBy(['variant' => $variant]) as $price) {
            if (!$price->isDefault()) {
                $this->em->remove($price);
            }
        }
        $seen = [];
        foreach ($rows as $row) {
            $key = ($row['customerGroup']?->getId()->toRfc4122() ?? '-').'/'.$row['minQuantity'];
            if (isset($seen[$key]) || (null === $row['customerGroup'] && 1 === $row['minQuantity'])) {
                continue; // duplicates and the default price itself are ignored
            }
            $seen[$key] = true;
            $this->em->persist(new Price($variant, $row['amount'], $row['customerGroup'], $row['minQuantity']));
        }
    }
}
