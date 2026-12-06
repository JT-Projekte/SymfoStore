<?php

declare(strict_types=1);

namespace App\Customer\UI\Storefront;

use App\Catalog\Application\Query\ProductListingQuery;
use App\Catalog\Domain\Product;
use App\Catalog\UI\Storefront\CatalogUrlGenerator;
use App\Customer\Domain\Customer;
use App\Customer\Domain\WishlistItem;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;

final class WishlistController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    /**
     * Adds or removes a product. Guests are sent to the login and come back afterwards.
     */
    #[Route(path: ['de' => '/merkzettel/{productId}', 'en' => '/en/wishlist/{productId}'], name: 'wishlist_toggle', requirements: ['productId' => '[0-9a-f-]{36}'], methods: ['POST'])]
    public function toggle(Request $request, string $productId, CatalogUrlGenerator $urls, ClockInterface $clock): RedirectResponse
    {
        $product = $this->em->find(Product::class, Uuid::fromString($productId));
        if (!$product instanceof Product || !$this->isCsrfTokenValid('wishlist', $request->request->getString('_token'))) {
            throw $this->createNotFoundException();
        }
        $back = 'account' === $request->request->getString('back')
            ? $this->generateUrl('customer_wishlist')
            : $urls->productUrl($product, $request->getLocale());

        $customer = $this->getUser();
        if (!$customer instanceof Customer) {
            $request->getSession()->set('_security.main.target_path', $back);
            $this->addFlash('info', 'wishlist.login_required');

            return $this->redirectToRoute('customer_login');
        }

        $item = $this->em->getRepository(WishlistItem::class)->findOneBy(['customer' => $customer, 'product' => $product]);
        if ($item instanceof WishlistItem) {
            $this->em->remove($item);
            $this->addFlash('success', 'wishlist.removed');
        } else {
            $this->em->persist(new WishlistItem($customer, $product, $clock->now()));
            $this->addFlash('success', 'wishlist.added');
        }
        $this->em->flush();

        return $this->redirect($back);
    }

    #[Route(path: ['de' => '/konto/merkzettel', 'en' => '/en/account/wishlist'], name: 'customer_wishlist', methods: ['GET'])]
    #[IsGranted('ROLE_CUSTOMER')]
    public function show(Request $request, ProductListingQuery $listing): Response
    {
        $items = $this->em->getRepository(WishlistItem::class)->findBy(['customer' => $this->getUser()], ['createdAt' => 'DESC']);

        return $this->render('storefront/customer/account/wishlist.html.twig', [
            'cards' => $listing->cardsByIds(array_map(static fn (WishlistItem $i): string => $i->getProduct()->getId()->toRfc4122(), $items), $request->getLocale()),
        ])->setPrivate();
    }
}
