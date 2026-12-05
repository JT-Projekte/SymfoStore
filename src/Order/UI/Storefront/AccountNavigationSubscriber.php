<?php

declare(strict_types=1);

namespace App\Order\UI\Storefront;

use App\Customer\UI\Storefront\AccountNavigationEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener]
final class AccountNavigationSubscriber
{
    public function __invoke(AccountNavigationEvent $event): void
    {
        $event->add('account_orders', 'account.orders', 10);
    }
}
