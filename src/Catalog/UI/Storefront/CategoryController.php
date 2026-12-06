<?php

declare(strict_types=1);

namespace App\Catalog\UI\Storefront;

use App\Catalog\Application\CategoryTree;
use App\Catalog\Application\Query\FilterFacetQuery;
use App\Catalog\Application\Query\ProductListingQuery;
use App\Catalog\Domain\Category;
use App\Catalog\Infrastructure\Doctrine\CatalogRepository;
use App\Seo\Application\SlugHistoryResolver;
use App\Seo\Domain\SlugHistory;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

final class CategoryController extends AbstractController
{
    public const string SLUG = '[a-z0-9]+(?:-[a-z0-9]+)*';

    #[Route(
        path: ['de' => '/{categorySlug}', 'en' => '/en/{categorySlug}'],
        name: 'category_show',
        requirements: ['categorySlug' => '(?!en$)'.self::SLUG],
        methods: ['GET'],
        priority: -100,
    )]
    public function __invoke(
        Request $request,
        string $categorySlug,
        CatalogRepository $catalog,
        CategoryTree $tree,
        ListingRequestParser $parser,
        ProductListingQuery $listing,
        FilterFacetQuery $facets,
        CatalogUrlGenerator $urls,
        SlugHistoryResolver $slugHistory,
    ): Response {
        $locale = $request->getLocale();
        $category = $catalog->findActiveCategoryBySlug($categorySlug, $locale);
        if (!$category instanceof Category) {
            $formerId = $slugHistory->resolve(SlugHistory::CATEGORY, $locale, $categorySlug);
            $former = $formerId instanceof Uuid ? $catalog->findActiveCategory($formerId) : null;
            if ($former instanceof Category) {
                return $this->redirect($urls->categoryUrl($former, $locale).($request->getQueryString() ? '?'.$request->getQueryString() : ''), 301);
            }
            throw $this->createNotFoundException();
        }
        // Old or fallback-language slug → canonical URL.
        if ($category->getSlug($locale) !== $categorySlug) {
            return $this->redirect($urls->categoryUrl($category, $locale).($request->getQueryString() ? '?'.$request->getQueryString() : ''), 301);
        }

        $criteria = $parser->parse($request);
        $criteria->categoryIds = $tree->subtreeIds($category->getId());
        $result = $listing->find($criteria);

        if ($criteria->page > $result->pageCount() && $result->total > 0) {
            throw $this->createNotFoundException();
        }

        $request->attributes->set('_alternates', array_combine(
            ['de', 'en'],
            array_map(static fn (string $l): string => $urls->categoryUrl($category, $l), ['de', 'en']),
        ));

        $response = $this->render('storefront/catalog/category.html.twig', [
            'category' => $category,
            'listing' => $result,
            'criteria' => $criteria,
            'facets' => $facets->facets($criteria->categoryIds, $locale),
            'noindex' => $criteria->hasFilters() || 'default' !== $criteria->sort,
        ]);

        return $response->setPublic()->setMaxAge(0)->setSharedMaxAge(300);
    }
}
