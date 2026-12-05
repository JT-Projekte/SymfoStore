<?php

declare(strict_types=1);

namespace App\Cart\Application;

use App\Cart\Domain\Cart;
use App\Customer\Domain\Customer;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Resolves the current cart: the customer's cart when logged in, otherwise the guest cart
 * referenced by the "cart" cookie. The cookie is written by CartCookieListener.
 * Resettable, so long-running runtimes never reuse a cart across requests.
 */
final class CartProvider implements ResetInterface
{
    public const string COOKIE = 'symfostore_cart';
    public const string NEW_TOKEN_ATTRIBUTE = '_symfostore_new_cart_token';

    private ?Cart $current = null;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly RequestStack $requestStack,
        private readonly Security $security,
        private readonly ClockInterface $clock,
    ) {
    }

    public function current(): ?Cart
    {
        if ($this->current instanceof Cart) {
            return $this->current;
        }

        $customer = $this->security->getUser();
        if ($customer instanceof Customer) {
            return $this->current = $this->em->getRepository(Cart::class)->findOneBy(['customer' => $customer], ['lastActivityAt' => 'DESC']);
        }

        $token = $this->requestStack->getMainRequest()?->cookies->get(self::COOKIE);
        if (!\is_string($token) || 1 !== preg_match('/^[A-Za-z0-9_-]{32,64}$/', $token)) {
            return null;
        }
        $cart = $this->em->getRepository(Cart::class)->findOneBy(['token' => $token]);

        // A guest must never resume a customer's cart through a stale cookie.
        return $this->current = (null !== $cart && null === $cart->getCustomer()) ? $cart : null;
    }

    public function currentOrCreate(): Cart
    {
        $cart = $this->current();
        if ($cart instanceof Cart) {
            return $cart;
        }

        $request = $this->requestStack->getMainRequest();
        $cart = new Cart(self::newToken(), $request?->getLocale() ?? 'de', $this->clock->now());
        $customer = $this->security->getUser();
        if ($customer instanceof Customer) {
            $cart->assignCustomer($customer);
        } else {
            $request?->attributes->set(self::NEW_TOKEN_ATTRIBUTE, $cart->getToken());
        }
        $this->em->persist($cart);

        return $this->current = $cart;
    }

    public function forget(): void
    {
        $this->current = null;
    }

    public function reset(): void
    {
        $this->current = null;
    }

    public static function newToken(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }
}
