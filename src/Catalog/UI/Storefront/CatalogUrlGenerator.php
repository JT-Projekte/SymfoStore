<?php

declare(strict_types=1);

namespace App\Catalog\UI\Storefront;

use App\Catalog\Application\Query\ProductCard;
use App\Catalog\Domain\Category;
use App\Catalog\Domain\Product;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Attribute\AsTwigFunction;

/**
 * Builds canonical storefront URLs: /{category}/{product} (de) and /en/{category}/{product}.
 */
final readonly class CatalogUrlGenerator
{
    public const string NO_CATEGORY_SEGMENT = 'p';

    public function __construct(private UrlGeneratorInterface $urlGenerator)
    {
    }

    #[AsTwigFunction('product_url')]
    public function productUrl(Product|ProductCard $product, string $locale, bool $absolute = false): string
    {
        if ($product instanceof ProductCard) {
            $categorySlug = '' !== $product->categorySlug ? $product->categorySlug : self::NO_CATEGORY_SEGMENT;
            $slug = $product->slug;
        } else {
            $categorySlug = $product->getMainCategory()?->getSlug($locale) ?: self::NO_CATEGORY_SEGMENT;
            $slug = $product->getSlug($locale);
        }

        return $this->urlGenerator->generate('product_show', [
            '_locale' => $locale,
            'categorySlug' => $categorySlug,
            'productSlug' => $slug,
        ], $absolute ? UrlGeneratorInterface::ABSOLUTE_URL : UrlGeneratorInterface::ABSOLUTE_PATH);
    }

    #[AsTwigFunction('category_url')]
    public function categoryUrl(Category|string $category, string $locale, bool $absolute = false): string
    {
        $slug = $category instanceof Category ? $category->getSlug($locale) : $category;

        return $this->urlGenerator->generate('category_show', ['_locale' => $locale, 'categorySlug' => $slug], $absolute ? UrlGeneratorInterface::ABSOLUTE_URL : UrlGeneratorInterface::ABSOLUTE_PATH);
    }
}
