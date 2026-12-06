<?php

declare(strict_types=1);

namespace App\Customer\UI\Storefront;

use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Twig\Attribute\AsTwigFunction;

/**
 * Customer account menu. Other modules (orders, downloads, …) and merchant bundles
 * add entries by listening to AccountNavigationEvent.
 */
final readonly class AccountNavigation
{
    public function __construct(private EventDispatcherInterface $dispatcher)
    {
    }

    /**
     * @return list<array{route: string, label: string, position: int}>
     */
    #[AsTwigFunction('account_navigation')]
    public function items(): array
    {
        $event = new AccountNavigationEvent([
            ['route' => 'customer_account', 'label' => 'account.overview', 'position' => 0],
            ['route' => 'customer_wishlist', 'label' => 'account.wishlist', 'position' => 60],
            ['route' => 'customer_addresses', 'label' => 'account.addresses', 'position' => 70],
            ['route' => 'customer_newsletter', 'label' => 'newsletter.title', 'position' => 75],
            ['route' => 'customer_profile', 'label' => 'account.profile', 'position' => 80],
            ['route' => 'customer_privacy', 'label' => 'account.privacy', 'position' => 95],
            ['route' => 'customer_password', 'label' => 'account.change_password', 'position' => 90],
        ]);
        $this->dispatcher->dispatch($event);
        $items = $event->items;
        usort($items, static fn (array $a, array $b): int => $a['position'] <=> $b['position']);

        return $items;
    }
}
