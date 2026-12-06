<?php

declare(strict_types=1);

namespace App\System\Infrastructure;

use App\System\Application\Installer;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Sends every request to the web installer until the shop is installed.
 * Runs before the firewall, so a missing schema cannot break the request.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 30)]
final readonly class InstallationGuard
{
    public function __construct(private Installer $installer)
    {
    }

    public function __invoke(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }
        $path = $event->getRequest()->getPathInfo();
        if (1 === preg_match('#^/(install|_wdt|_profiler|_error|assets/|media/|favicon)#', $path)) {
            return;
        }
        if (!$this->installer->isInstalled()) {
            $event->setResponse(new RedirectResponse('/install'));
        }
    }
}
