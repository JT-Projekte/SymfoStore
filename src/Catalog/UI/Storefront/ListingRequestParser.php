<?php

declare(strict_types=1);

namespace App\Catalog\UI\Storefront;

use App\Catalog\Application\Query\ProductListingCriteria;
use App\Settings\Application\ShopSettingsProvider;
use App\Shared\Domain\Money;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Uid\Uuid;

/**
 * Maps query parameters (?f[color][]=…&manufacturer=…&min=…&max=…&sort=…&page=…) to criteria.
 */
final readonly class ListingRequestParser
{
    public function __construct(private ShopSettingsProvider $settings)
    {
    }

    public function parse(Request $request): ProductListingCriteria
    {
        $criteria = new ProductListingCriteria($request->getLocale());
        $criteria->perPage = $this->settings->get()->productsPerPage;
        $criteria->page = max(1, min(1000, $request->query->getInt('page', 1)));

        $sort = $request->query->getString('sort', 'default');
        $criteria->sort = \in_array($sort, ProductListingCriteria::SORTS, true) ? $sort : 'default';

        $filters = $request->query->all('f');
        foreach ($filters as $code => $values) {
            if (!\is_string($code) || 1 !== preg_match('/^[a-z0-9_]{1,60}$/', $code)) {
                continue;
            }
            $ids = [];
            foreach ((array) $values as $value) {
                if (\is_string($value) && Uuid::isValid($value)) {
                    $ids[] = Uuid::fromString($value);
                }
            }
            if ([] !== $ids) {
                $criteria->propertyFilters[$code] = \array_slice($ids, 0, 20);
            }
        }

        $manufacturer = $request->query->getString('manufacturer');
        if (Uuid::isValid($manufacturer)) {
            $criteria->manufacturerId = Uuid::fromString($manufacturer);
        }

        $currency = $this->settings->currency();
        foreach (['min' => 'priceMin', 'max' => 'priceMax'] as $param => $property) {
            $raw = str_replace(',', '.', $request->query->getString($param));
            if (1 === preg_match('/^\d{1,7}(\.\d{1,2})?$/', $raw) && is_numeric($raw)) {
                $criteria->{$property} = Money::of($raw, $currency)->amount();
            }
        }

        return $criteria;
    }
}
