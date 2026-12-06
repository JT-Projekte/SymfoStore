<?php

declare(strict_types=1);

namespace App\Pricing\Infrastructure;

use App\Customer\Domain\CustomerGroup;
use App\Pricing\Application\PricingContext;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Catalog pages are publicly cacheable – except for customers of a group with own prices
 * or net display: their pages must never end up in a shared cache.
 */
#[AsEventListener(event: KernelEvents::RESPONSE, priority: -10)]
final readonly class PersonalizedPriceCacheListener
{
    public function __construct(private PricingContext $context)
    {
    }

    public function __invoke(ResponseEvent $event): void
    {
        $response = $event->getResponse();
        if (!$event->isMainRequest() || !$response->headers->hasCacheControlDirective('public') || !$this->context->group() instanceof CustomerGroup) {
            return;
        }
        $response->setPrivate();
        $response->headers->removeCacheControlDirective('s-maxage');
    }
}
