<?php

declare(strict_types=1);

namespace App\Cart\UI\Storefront;

use App\Cart\Application\CartException;
use App\Cart\Application\CartProvider;
use App\Cart\Application\CartService;
use App\Cart\Domain\Cart;
use App\Checkout\Application\CartTotalsCalculator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\UX\Turbo\TurboBundle;

final class CartController extends AbstractController
{
    public function __construct(
        private readonly CartProvider $carts,
        private readonly CartService $cartService,
        private readonly CartTotalsCalculator $calculator,
        private readonly TranslatorInterface $translator,
    ) {
    }

    #[Route(path: ['de' => '/warenkorb', 'en' => '/en/cart'], name: 'cart_show', methods: ['GET'])]
    public function show(): Response
    {
        $cart = $this->carts->current();

        $response = $this->render('storefront/cart/show.html.twig', [
            'cart' => $cart,
            'totals' => $cart instanceof Cart ? $this->calculator->calculate($cart) : null,
        ]);
        $response->headers->set('X-Robots-Tag', 'noindex');

        return $response->setPrivate();
    }

    /**
     * Header mini-cart, loaded as a Turbo frame so that catalog pages stay cacheable.
     */
    #[Route(path: '/{_locale}/_cart/mini', name: 'cart_mini', requirements: ['_locale' => 'de|en'], methods: ['GET'])]
    public function mini(): Response
    {
        $cart = $this->carts->current();

        return $this->render('storefront/cart/_mini.html.twig', [
            'count' => $cart?->itemCount() ?? 0,
            'totals' => !$cart instanceof Cart || $cart->isEmpty() ? null : $this->calculator->calculate($cart),
        ])->setPrivate();
    }

    #[Route(path: ['de' => '/warenkorb/hinzufuegen', 'en' => '/en/cart/add'], name: 'cart_add', methods: ['POST'])]
    public function add(Request $request): Response
    {
        if (!$this->isCsrfTokenValid('cart', $request->request->getString('_token'))) {
            return $this->fail($request, 'flash.invalid_csrf');
        }
        try {
            $cart = $this->cartService->add($request->request->getString('variant'), max(1, $request->request->getInt('quantity', 1)));
        } catch (CartException $e) {
            return $this->fail($request, $e->getMessage(), $e->parameters);
        }

        $message = $this->translator->trans('cart.added');
        if (TurboBundle::STREAM_FORMAT === $request->getPreferredFormat()) {
            $request->setRequestFormat(TurboBundle::STREAM_FORMAT);

            return $this->render('storefront/cart/added.stream.html.twig', [
                'message' => $message,
                'count' => $cart->itemCount(),
                'totals' => $this->calculator->calculate($cart),
            ]);
        }

        $this->addFlash('success', $message);

        return $this->redirectToRoute('cart_show');
    }

    #[Route(path: ['de' => '/warenkorb/position/{itemId}', 'en' => '/en/cart/item/{itemId}'], name: 'cart_update', methods: ['POST'])]
    public function update(Request $request, string $itemId): Response
    {
        if (!$this->isCsrfTokenValid('cart', $request->request->getString('_token'))) {
            return $this->fail($request, 'flash.invalid_csrf');
        }
        try {
            if ($request->request->has('remove')) {
                $this->cartService->remove($itemId);
            } else {
                $this->cartService->changeQuantity($itemId, $request->request->getInt('quantity', 1));
            }
        } catch (CartException $e) {
            $this->addFlash('error', $this->translator->trans($e->getMessage(), $e->parameters));
        }

        return $this->redirectToRoute('cart_show', status: Response::HTTP_SEE_OTHER);
    }

    #[Route(path: ['de' => '/warenkorb/gutschein', 'en' => '/en/cart/coupon'], name: 'cart_coupon', methods: ['POST'])]
    public function coupon(Request $request, #[Target('coupon.limiter')] RateLimiterFactoryInterface $limiter): Response
    {
        if (!$this->isCsrfTokenValid('cart', $request->request->getString('_token'))) {
            return $this->fail($request, 'flash.invalid_csrf');
        }
        if ($request->request->has('remove')) {
            $this->cartService->applyCoupon(null);

            return $this->redirectToRoute('cart_show', status: Response::HTTP_SEE_OTHER);
        }
        if (!$limiter->create($request->getClientIp() ?? 'unknown')->consume()->isAccepted()) {
            $this->addFlash('error', 'flash.too_many_requests');

            return $this->redirectToRoute('cart_show', status: Response::HTTP_SEE_OTHER);
        }

        $cart = $this->cartService->applyCoupon(mb_substr($request->request->getString('code'), 0, 40));
        if ($cart instanceof Cart) {
            $totals = $this->calculator->calculate($cart);
            if (null !== $totals->couponError) {
                $this->addFlash('error', $totals->couponError);
                $this->cartService->applyCoupon(null);
            } else {
                $this->addFlash('success', 'coupon.applied');
            }
        }

        return $this->redirectToRoute('cart_show', status: Response::HTTP_SEE_OTHER);
    }

    /**
     * @param array<string, int|string> $parameters
     */
    private function fail(Request $request, string $message, array $parameters = []): Response
    {
        $text = $this->translator->trans($message, $parameters);
        if (TurboBundle::STREAM_FORMAT === $request->getPreferredFormat()) {
            $request->setRequestFormat(TurboBundle::STREAM_FORMAT);

            return $this->render('storefront/cart/error.stream.html.twig', ['message' => $text], new Response(null, Response::HTTP_UNPROCESSABLE_ENTITY));
        }
        $this->addFlash('error', $text);

        // Only redirect back to our own host (no open redirect via a forged Referer).
        $referer = (string) $request->headers->get('referer');
        $target = parse_url($referer, \PHP_URL_HOST) === $request->getHost() ? $referer : $this->generateUrl('cart_show');

        return $this->redirect($target, Response::HTTP_SEE_OTHER);
    }
}
