<?php

declare(strict_types=1);

namespace App\Catalog\UI\Storefront;

use App\Catalog\Application\Query\ProductCard;
use App\Catalog\Application\Query\ProductListingCriteria;
use App\Catalog\Application\Query\ProductListingQuery;
use App\Catalog\Domain\Category;
use App\Catalog\Domain\Product;
use App\Catalog\Infrastructure\Doctrine\CatalogRepository;
use App\Seo\Application\SlugHistoryResolver;
use App\Seo\Domain\SlugHistory;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

final class ProductController extends AbstractController
{
    #[Route(
        path: ['de' => '/{categorySlug}/{productSlug}', 'en' => '/en/{categorySlug}/{productSlug}'],
        name: 'product_show',
        requirements: ['categorySlug' => '(?!en$)'.CategoryController::SLUG, 'productSlug' => CategoryController::SLUG],
        methods: ['GET'],
        priority: -100,
    )]
    public function __invoke(Request $request, string $categorySlug, string $productSlug, CatalogRepository $catalog, CatalogUrlGenerator $urls, SlugHistoryResolver $slugHistory, ProductListingQuery $listing): Response
    {
        $locale = $request->getLocale();
        $product = $catalog->findActiveProductBySlug($productSlug, $locale);
        if (!$product instanceof Product) {
            // Renamed product: 301 from the old slug to the current URL.
            $formerId = $slugHistory->resolve(SlugHistory::PRODUCT, $locale, $productSlug);
            $former = $formerId instanceof Uuid ? $catalog->findActiveProduct($formerId) : null;
            if ($former instanceof Product) {
                return $this->redirect($urls->productUrl($former, $locale), 301);
            }
        }
        if (!$product instanceof Product || $product->getActiveVariants()->isEmpty()) {
            throw $this->createNotFoundException();
        }

        // One canonical URL per product: redirect other category paths / slugs (no duplicate content).
        $canonical = $urls->productUrl($product, $locale);
        if ($canonical !== $request->getPathInfo()) {
            return $this->redirect($canonical.($request->getQueryString() ? '?'.$request->getQueryString() : ''), 301);
        }

        $request->attributes->set('_alternates', [
            'de' => $urls->productUrl($product, 'de'),
            'en' => $urls->productUrl($product, 'en'),
        ]);

        $response = $this->render('storefront/catalog/product.html.twig', [
            'product' => $product,
            'translation' => $product->translation($locale),
            'breadcrumbs' => $product->getMainCategory()?->getPath() ?? [],
            'preselectedVariant' => $request->query->getString('variant') ?: null,
            'related' => $this->related($product, $locale, $listing),
        ]);

        return $response->setPublic()->setMaxAge(0)->setSharedMaxAge(300);
    }

    /**
     * Cross-selling products, or other products of the main category as a fallback.
     *
     * @return list<ProductCard>
     */
    private function related(Product $product, string $locale, ProductListingQuery $listing): array
    {
        $ids = \array_slice(array_map(static fn (Product $p): string => $p->getId()->toRfc4122(), $product->getCrossSelling()->toArray()), 0, 8);
        if ([] !== $ids) {
            return $listing->cardsByIds(array_values($ids), $locale);
        }
        if (!$product->getMainCategory() instanceof Category) {
            return [];
        }
        $criteria = new ProductListingCriteria($locale);
        $criteria->categoryIds = [$product->getMainCategory()->getId()->toBinary()];
        $criteria->perPage = 5;
        $self = $product->getId()->toRfc4122();

        return \array_slice(array_values(array_filter($listing->find($criteria)->items, static fn (ProductCard $c): bool => $c->id !== $self)), 0, 4);
    }
}
