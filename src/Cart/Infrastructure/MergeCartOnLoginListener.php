<?php

declare(strict_types=1);

namespace App\Cart\Infrastructure;

use App\Cart\Application\CartProvider;
use App\Cart\Domain\Cart;
use App\Customer\Domain\Customer;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

/**
 * After a customer logs in, the guest cart is merged into the customer's cart.
 */
#[AsEventListener]
final readonly class MergeCartOnLoginListener
{
    public function __construct(
        private EntityManagerInterface $em,
        private ClockInterface $clock,
        private CartProvider $carts,
    ) {
    }

    public function __invoke(LoginSuccessEvent $event): void
    {
        $customer = $event->getUser();
        $token = $event->getRequest()->cookies->get(CartProvider::COOKIE);
        if (!$customer instanceof Customer || !\is_string($token)) {
            return;
        }

        $repository = $this->em->getRepository(Cart::class);
        $guestCart = $repository->findOneBy(['token' => $token, 'customer' => null]);
        if (!$guestCart instanceof Cart) {
            return;
        }

        $customerCart = $repository->findOneBy(['customer' => $customer], ['lastActivityAt' => 'DESC']);
        $now = $this->clock->now();
        if ($customerCart instanceof Cart) {
            $customerCart->mergeFrom($guestCart, $now);
            $this->em->remove($guestCart);
        } else {
            $guestCart->assignCustomer($customer);
        }
        $this->em->flush();
        $this->carts->forget();

        $event->getResponse()?->headers->clearCookie(CartProvider::COOKIE);
    }
}
