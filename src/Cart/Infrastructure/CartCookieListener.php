<?php

declare(strict_types=1);

namespace App\Cart\Infrastructure;

use App\Cart\Application\CartProvider;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpKernel\Event\ResponseEvent;

/**
 * Sends the guest cart cookie (HttpOnly, SameSite=Lax, 30 days) when a cart was created.
 * The cookie is technically necessary and therefore allowed without consent.
 */
#[AsEventListener]
final class CartCookieListener
{
    public function __invoke(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }
        $token = $event->getRequest()->attributes->get(CartProvider::NEW_TOKEN_ATTRIBUTE);
        if (\is_string($token)) {
            $event->getResponse()->headers->setCookie(
                Cookie::create(CartProvider::COOKIE, $token, new \DateTimeImmutable('+30 days'), '/', null, null, true, false, Cookie::SAMESITE_LAX),
            );
        }
    }
}
