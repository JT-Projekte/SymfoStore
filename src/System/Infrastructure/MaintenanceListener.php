<?php

declare(strict_types=1);

namespace App\System\Infrastructure;

use App\System\Application\Maintenance;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Twig\Environment;

/**
 * Answers 503 while `symfostore:update` (or `symfostore:maintenance on`) runs.
 * IPs in MAINTENANCE_ALLOWED_IPS (comma-separated, CIDR allowed) can still use the shop.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 250)]
final readonly class MaintenanceListener
{
    public function __construct(
        private Maintenance $maintenance,
        private Environment $twig,
        #[Autowire('%env(default::MAINTENANCE_ALLOWED_IPS)%')]
        private ?string $allowedIps,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        if (!$event->isMainRequest() || !$this->maintenance->isEnabled()) {
            return;
        }
        $request = $event->getRequest();
        $allowed = array_filter(array_map(trim(...), explode(',', (string) $this->allowedIps)));
        if ([] !== $allowed && IpUtils::checkIp((string) $request->getClientIp(), $allowed)) {
            return;
        }
        // Payment providers retry webhooks, so a 503 loses nothing.
        $request->setLocale($request->getPreferredLanguage(['de', 'en']) ?? 'de');
        $event->setResponse(new Response($this->twig->render('maintenance.html.twig'), Response::HTTP_SERVICE_UNAVAILABLE, [
            'Retry-After' => '300',
            'Cache-Control' => 'no-store',
        ]));
    }
}
