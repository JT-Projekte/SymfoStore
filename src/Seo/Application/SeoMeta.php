<?php

declare(strict_types=1);

namespace App\Seo\Application;

use App\Catalog\Application\ReviewQuery;
use App\Catalog\Domain\Category;
use App\Catalog\Domain\Manufacturer;
use App\Catalog\Domain\Product;
use App\Catalog\Domain\ProductVariant;
use App\Catalog\Domain\Review;
use App\Inventory\Application\StockQuery;
use App\Pricing\Application\PriceQuery;
use App\Settings\Application\ShopSettingsProvider;
use App\Shared\Domain\Money;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Meta titles/descriptions from templates and schema.org structured data (JSON-LD).
 */
final readonly class SeoMeta
{
    public function __construct(
        private ShopSettingsProvider $settings,
        private PriceQuery $prices,
        private StockQuery $stock,
        private UrlGeneratorInterface $urls,
        private ReviewQuery $reviews,
    ) {
    }

    public function productTitle(Product $product, string $locale): string
    {
        $custom = $product->translation($locale)?->getMetaTitle();

        return null !== $custom && '' !== $custom ? $custom : $this->render($this->settings->get()->productTitleTemplate, $this->productVars($product, $locale));
    }

    public function productDescription(Product $product, string $locale): string
    {
        $custom = $product->translation($locale)?->getMetaDescription();
        $text = null !== $custom && '' !== $custom ? $custom : $this->render($this->settings->get()->productDescriptionTemplate, $this->productVars($product, $locale));

        return $this->truncate($text, 160);
    }

    public function categoryTitle(Category $category, string $locale): string
    {
        $custom = $category->translation($locale)?->getMetaTitle();

        return null !== $custom && '' !== $custom ? $custom : $this->render($this->settings->get()->categoryTitleTemplate, ['name' => $category->getName($locale)]);
    }

    /**
     * @param array<string, string> $vars
     */
    public function render(string $template, array $vars): string
    {
        $replacements = ['{shop}' => $this->settings->get()->shopName];
        foreach ($vars as $key => $value) {
            $replacements['{'.$key.'}'] = $value;
        }

        return trim((string) preg_replace('/\s+/', ' ', strtr($template, $replacements)));
    }

    /**
     * @param list<array{name: string, url: string}> $items
     *
     * @return array<string, mixed>
     */
    public function breadcrumbList(array $items): array
    {
        $elements = [];
        foreach ($items as $i => $item) {
            $elements[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $item['name'], 'item' => $item['url']];
        }

        return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $elements];
    }

    /**
     * @return array<string, mixed>
     */
    public function product(Product $product, string $locale, string $url, ?string $imageUrl): array
    {
        $variants = array_values($product->getActiveVariants()->toArray());
        $ids = array_map(static fn (ProductVariant $v): Uuid => $v->getId(), $variants);
        $prices = $this->prices->defaultPricesForVariants($ids);
        $stock = $this->stock->availableForVariants($ids);
        $currency = $this->settings->currency();

        $offers = [];
        $amounts = [];
        foreach ($variants as $variant) {
            $id = $variant->getId()->toRfc4122();
            if (!isset($prices[$id])) {
                continue;
            }
            $available = \array_key_exists($id, $stock) ? $stock[$id] : 0;
            $amounts[] = $prices[$id]['amount'];
            $offers[] = array_filter([
                '@type' => 'Offer',
                'sku' => $variant->getSku(),
                'gtin13' => $variant->getEan(),
                'price' => $prices[$id]['amount']->toDecimal(),
                'priceCurrency' => $currency,
                'availability' => null === $available || $available > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                'itemCondition' => 'https://schema.org/NewCondition',
                'url' => $url.(\count($variants) > 1 ? '?variant='.$id : ''),
                'seller' => ['@type' => 'Organization', 'name' => $this->settings->get()->companyName],
            ], static fn (string|array|null $v): bool => null !== $v);
        }

        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->getName($locale),
            'description' => $this->truncate($this->plain($product->translation($locale)?->getDescription() ?? $product->translation($locale)?->getShortDescription()), 5000),
            'sku' => $variants[0]?->getSku() ?? null,
            'url' => $url,
            'image' => $imageUrl,
            'brand' => $product->getManufacturer() instanceof Manufacturer ? ['@type' => 'Brand', 'name' => $product->getManufacturer()->getName()] : null,
            'category' => $product->getMainCategory()?->getName($locale),
        ];
        if (\count($offers) > 1) {
            usort($amounts, static fn (Money $a, Money $b): int => $a->compareTo($b));
            $data['offers'] = ['@type' => 'AggregateOffer', 'priceCurrency' => $currency, 'lowPrice' => $amounts[0]->toDecimal(), 'highPrice' => $amounts[\count($amounts) - 1]->toDecimal(), 'offerCount' => \count($offers), 'offers' => $offers];
        } elseif (1 === \count($offers)) {
            $data['offers'] = $offers[0];
        }

        $summary = $this->reviews->summary($product);
        if (null !== $summary) {
            $data['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => $summary['average'], 'reviewCount' => $summary['count'], 'bestRating' => 5, 'worstRating' => 1];
            $data['review'] = array_map(static fn (Review $r): array => array_filter([
                '@type' => 'Review',
                'reviewRating' => ['@type' => 'Rating', 'ratingValue' => $r->getRating(), 'bestRating' => 5],
                'author' => ['@type' => 'Person', 'name' => $r->getAuthorName()],
                'name' => $r->getTitle(),
                'reviewBody' => $r->getBody(),
                'datePublished' => $r->getCreatedAt()->format('Y-m-d'),
            ], static fn (mixed $v): bool => null !== $v), $this->reviews->latest($product, 5));
        }

        return array_filter($data, static fn (mixed $v): bool => null !== $v && '' !== $v);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function siteGraph(string $locale): array
    {
        $s = $this->settings->get();
        $home = $this->urls->generate('home', ['_locale' => $locale], UrlGeneratorInterface::ABSOLUTE_URL);

        return [
            [
                '@context' => 'https://schema.org',
                '@type' => 'Organization',
                'name' => $s->companyName,
                'url' => $home,
                'email' => $s->contactEmail,
                'telephone' => $s->phone,
                'vatID' => $s->vatId,
                'address' => ['@type' => 'PostalAddress', 'streetAddress' => $s->street, 'postalCode' => $s->postalCode, 'addressLocality' => $s->city, 'addressCountry' => $s->countryCode],
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                'name' => $s->shopName,
                'url' => $home,
                'inLanguage' => $locale,
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => ['@type' => 'EntryPoint', 'urlTemplate' => $this->urls->generate('search', ['_locale' => $locale], UrlGeneratorInterface::ABSOLUTE_URL).'?q={search_term_string}'],
                    'query-input' => 'required name=search_term_string',
                ],
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function productVars(Product $product, string $locale): array
    {
        return [
            'name' => $product->getName($locale),
            'manufacturer' => $product->getManufacturer()?->getName() ?? '',
            'category' => $product->getMainCategory()?->getName($locale) ?? '',
            'short' => $this->plain($product->translation($locale)?->getShortDescription()),
        ];
    }

    private function plain(?string $html): string
    {
        $html = (string) preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', ' ', (string) $html);
        $text = html_entity_decode(strip_tags((string) preg_replace('/<[^>]+>/', ' $0', $html)), \ENT_QUOTES | \ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    private function truncate(string $text, int $length): string
    {
        $text = trim((string) preg_replace('/\s+/', ' ', $text));

        return mb_strlen($text) <= $length ? $text : rtrim(mb_substr($text, 0, $length - 1)).'…';
    }
}
