<?php

declare(strict_types=1);

namespace App\Shipping\UI\Storefront;

use App\Shipping\Domain\Carrier;
use App\Shipping\Domain\ShippingMethod;
use Doctrine\ORM\EntityManagerInterface;
use Twig\Attribute\AsTwigFunction;

final readonly class PickupExtension
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    /**
     * Whether the shipping method (by code) is a collection in the shop.
     */
    #[AsTwigFunction('is_pickup')]
    public function isPickup(string $shippingMethodCode): bool
    {
        $method = $this->em->getRepository(ShippingMethod::class)->findOneBy(['code' => $shippingMethodCode]);

        return $method instanceof ShippingMethod && Carrier::Pickup === $method->getCarrier();
    }
}
