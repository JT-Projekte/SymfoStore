<?php

declare(strict_types=1);

namespace App\Catalog\UI\Storefront;

use App\Catalog\Domain\Product;
use App\Catalog\Infrastructure\Doctrine\CatalogRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ProductController extends AbstractController
{
    #[Route(
        path: ['de' => '/{categorySlug}/{productSlug}', 'en' => '/en/{categorySlug}/{productSlug}'],
        name: 'product_show',
        requirements: ['categorySlug' => '(?!en$)'.CategoryController::SLUG, 'productSlug' => CategoryController::SLUG],
        methods: ['GET'],
        priority: -100,
    )]
    public function __invoke(Request $request, string $categorySlug, string $productSlug, CatalogRepository $catalog, CatalogUrlGenerator $urls): Response
    {
        $locale = $request->getLocale();
        $product = $catalog->findActiveProductBySlug($productSlug, $locale);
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
        ]);

        return $response->setPublic()->setMaxAge(0)->setSharedMaxAge(300);
    }
}
