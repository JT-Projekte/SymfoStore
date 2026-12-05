<?php

declare(strict_types=1);

namespace App\Shipping\Application;

use App\Shared\Domain\Money;
use App\Shipping\Domain\ShippingMethod;
use App\Shipping\Domain\ShippingRate;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Public API of the Shipping module: which methods are available for a cart and what they cost.
 */
final readonly class ShippingCalculator
{
    public const string DIGITAL_DELIVERY = 'digital';

    public function __construct(private EntityManagerInterface $em)
    {
    }

    /**
     * @return list<ShippingOption> sorted by position
     */
    public function availableOptions(ShippingContext $context, string $locale): array
    {
        $currency = $context->orderValue->currency();
        if (!$context->requiresShipping) {
            return [new ShippingOption(self::DIGITAL_DELIVERY, 'digital', null, Money::zero($currency), true, null)];
        }

        $options = [];
        foreach ($this->activeMethods() as $method) {
            if ($context->packstation && !$method->isSupportsPackstation()) {
                continue;
            }
            $price = $this->priceFor($method, $context);
            if (!$price instanceof Money) {
                continue;
            }
            $threshold = null === $method->getFreeShippingThreshold() ? null : Money::ofMinor($method->getFreeShippingThreshold(), $currency);
            $free = $threshold instanceof Money && $context->orderValue->isGreaterThanOrEqual($threshold);
            $options[] = new ShippingOption(
                $method->getCode(),
                $method->getName($locale),
                $method->getDescription($locale),
                $free ? Money::zero($currency) : $price,
                $free || $price->isZero(),
                $threshold,
            );
        }

        return $options;
    }

    public function option(string $code, ShippingContext $context, string $locale): ?ShippingOption
    {
        foreach ($this->availableOptions($context, $locale) as $option) {
            if ($option->code === $code) {
                return $option;
            }
        }

        return null;
    }

    public function method(string $code): ?ShippingMethod
    {
        return $this->em->getRepository(ShippingMethod::class)->findOneBy(['code' => $code]);
    }

    /**
     * @return list<ShippingMethod>
     */
    public function activeMethods(): array
    {
        return $this->em->getRepository(ShippingMethod::class)->findBy(['active' => true], ['position' => 'ASC']);
    }

    /**
     * Countries any active method ships to (for the checkout country selection).
     *
     * @return list<string>
     */
    public function destinationCountries(): array
    {
        $countries = [];
        foreach ($this->activeMethods() as $method) {
            foreach ($method->getRates() as $rate) {
                foreach ($rate->getZone()?->getCountries() ?? [] as $country) {
                    $countries[$country] = true;
                }
            }
        }
        $list = array_keys($countries);
        sort($list);

        return $list;
    }

    /**
     * Price of the tightest matching tier in the zone covering the destination country.
     */
    private function priceFor(ShippingMethod $method, ShippingContext $context): ?Money
    {
        $best = null;
        foreach ($method->getRates() as $rate) {
            if (true !== $rate->getZone()?->covers($context->countryCode) || !$rate->matches($context->weightGrams, $context->orderValue)) {
                continue;
            }
            if (!$best instanceof ShippingRate || $this->isTighter($rate, $best)) {
                $best = $rate;
            }
        }

        return $best?->getPriceMoney($context->orderValue->currency());
    }

    private function isTighter(ShippingRate $candidate, ShippingRate $current): bool
    {
        if (null === $current->getUpTo()) {
            return true;
        }

        return null !== $candidate->getUpTo() && $candidate->getUpTo() < $current->getUpTo();
    }
}
