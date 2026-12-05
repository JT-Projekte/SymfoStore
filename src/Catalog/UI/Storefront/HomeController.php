<?php

declare(strict_types=1);

namespace App\Catalog\UI\Storefront;

use App\Catalog\Application\CategoryTree;
use App\Catalog\Application\Query\ProductListingCriteria;
use App\Catalog\Application\Query\ProductListingQuery;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route(path: ['de' => '/', 'en' => '/en'], name: 'home', methods: ['GET'])]
    public function __invoke(Request $request, ProductListingQuery $listing, CategoryTree $tree): Response
    {
        $featured = new ProductListingCriteria($request->getLocale());
        $featured->featuredOnly = true;
        $featured->perPage = 8;

        $newest = new ProductListingCriteria($request->getLocale());
        $newest->sort = 'newest';
        $newest->perPage = 8;

        $response = $this->render('storefront/home.html.twig', [
            'featured' => $listing->find($featured)->items,
            'newest' => $listing->find($newest)->items,
            'categories' => $tree->navigation($request->getLocale()),
        ]);

        return $response->setPublic()->setMaxAge(0)->setSharedMaxAge(300);
    }
}
