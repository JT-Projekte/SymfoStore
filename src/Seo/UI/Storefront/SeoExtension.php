<?php

declare(strict_types=1);

namespace App\Seo\UI\Storefront;

use App\Catalog\Domain\Category;
use App\Catalog\Domain\Product;
use App\Seo\Application\SeoMeta;
use Twig\Attribute\AsTwigFilter;
use Twig\Attribute\AsTwigFunction;

final readonly class SeoExtension
{
    public function __construct(private SeoMeta $meta)
    {
    }

    #[AsTwigFunction('seo_product_title')]
    public function productTitle(Product $product, string $locale): string
    {
        return $this->meta->productTitle($product, $locale);
    }

    #[AsTwigFunction('seo_product_description')]
    public function productDescription(Product $product, string $locale): string
    {
        return $this->meta->productDescription($product, $locale);
    }

    #[AsTwigFunction('seo_category_title')]
    public function categoryTitle(Category $category, string $locale): string
    {
        return $this->meta->categoryTitle($category, $locale);
    }

    /**
     * @return array<string, mixed>
     */
    #[AsTwigFunction('jsonld_product')]
    public function product(Product $product, string $locale, string $url, ?string $imageUrl = null): array
    {
        return $this->meta->product($product, $locale, $url, $imageUrl);
    }

    /**
     * @param list<array{name: string, url: string}> $items
     *
     * @return array<string, mixed>
     */
    #[AsTwigFunction('jsonld_breadcrumbs')]
    public function breadcrumbs(array $items): array
    {
        return $this->meta->breadcrumbList($items);
    }

    /**
     * @return list<array<string, mixed>>
     */
    #[AsTwigFunction('jsonld_site')]
    public function site(string $locale): array
    {
        return $this->meta->siteGraph($locale);
    }

    /**
     * Safe JSON for <script type="application/ld+json"> (no "</script>" breakout).
     */
    #[AsTwigFilter('jsonld', isSafe: ['html'])]
    public function encode(mixed $data): string
    {
        return '<script type="application/ld+json">'.json_encode($data, \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_HEX_TAG | \JSON_HEX_AMP | \JSON_THROW_ON_ERROR).'</script>';
    }
}
