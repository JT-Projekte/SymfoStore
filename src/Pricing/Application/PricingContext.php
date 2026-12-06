<?php

declare(strict_types=1);

namespace App\Pricing\Application;

use App\Customer\Domain\Customer;
use App\Customer\Domain\CustomerGroup;
use App\Settings\Application\ShopSettingsProvider;
use App\Shared\Domain\Money;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Uid\Uuid;
use Twig\Attribute\AsTwigFunction;

/**
 * Who is shopping: the logged-in customer's group decides prices and whether prices are
 * displayed net (B2B) or gross.
 */
final readonly class PricingContext
{
    public function __construct(
        private Security $security,
        private ShopSettingsProvider $settings,
        private RequestStack $requests,
    ) {
    }

    public function group(): ?CustomerGroup
    {
        // Without a session cookie nobody is logged in – and asking the firewall would start
        // the session, which makes every catalog page uncacheable.
        $request = $this->requests->getMainRequest();
        if ($request instanceof Request && !$request->hasPreviousSession()) {
            return null;
        }
        $user = $this->security->getUser();

        return $user instanceof Customer ? $user->getGroup() : null;
    }

    public function groupId(): ?Uuid
    {
        return $this->group()?->getId();
    }

    /**
     * Net prices plus "zzgl. MwSt." for B2B groups or when the shop shows net prices.
     */
    #[AsTwigFunction('net_prices')]
    public function displayNet(): bool
    {
        if ($this->settings->get()->smallBusiness) {
            return false;
        }

        return true === $this->group()?->isDisplayNetPrices() || !$this->settings->get()->displayGrossPrices;
    }

    /**
     * Price as displayed: net when displayNet(), otherwise the gross price itself.
     */
    #[AsTwigFunction('display_price')]
    public function displayPrice(Money $gross, int $taxRateBasisPoints): Money
    {
        return $this->displayNet() && $taxRateBasisPoints > 0 ? $gross->grossToNet($taxRateBasisPoints) : $gross;
    }
}
