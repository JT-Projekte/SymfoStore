<?php

declare(strict_types=1);

namespace App\Catalog\UI\Storefront;

use App\Catalog\Application\Query\ProductListingQuery;
use App\Catalog\Application\Search\ProductSearchInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class SearchController extends AbstractController
{
    #[Route(path: ['de' => '/suche', 'en' => '/en/search'], name: 'search', methods: ['GET'])]
    public function __invoke(Request $request, ListingRequestParser $parser, ProductSearchInterface $search, ProductListingQuery $listing): Response
    {
        $term = trim(mb_substr($request->query->getString('q'), 0, 100));
        $criteria = $parser->parse($request);
        $result = '' !== $term ? $search->search($term, $criteria) : null;

        return $this->render('storefront/catalog/search.html.twig', [
            'term' => $term,
            'listing' => $result,
            'criteria' => $criteria,
            'noindex' => true,
        ]);
    }
}
