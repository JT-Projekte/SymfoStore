<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Security headers incl. a nonce-based Content-Security-Policy for the storefront.
 * The admin (EasyAdmin) needs inline scripts and gets a policy without nonces.
 * Merchants extend the policy via the `symfostore.csp_extra` parameter, e.g. for
 * an analytics tool loaded after consent (docs/security.md). See ADR 0012.
 *
 * Runs before the web profiler (priority -128), which adds its own nonces in dev.
 */
#[AsEventListener(event: KernelEvents::RESPONSE, priority: 8)]
final readonly class SecurityHeadersSubscriber
{
    /**
     * @param array<string, list<string>> $extra additional sources per directive
     */
    public function __construct(
        private CspNonce $nonce,
        #[Autowire('%symfostore.admin_path%')]
        private string $adminPath,
        #[Autowire('%symfostore.csp_extra%')]
        private array $extra,
        #[Autowire('%kernel.environment%')]
        private string $environment,
    ) {
    }

    public function __invoke(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }
        $request = $event->getRequest();
        $headers = $event->getResponse()->headers;

        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), interest-cohort=()');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        if ($request->isSecure() && 'prod' === $this->environment) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000');
        }
        if ($headers->has('Content-Security-Policy')) {
            return;
        }

        $isAdmin = 1 === preg_match('#^/'.preg_quote($this->adminPath, '#').'(/|$)#', $request->getPathInfo());
        $directives = [
            'default-src' => ["'self'"],
            'script-src' => $isAdmin ? ["'self'", "'unsafe-inline'"] : ["'self'", "'nonce-".$this->nonce->get()."'"],
            'style-src' => ["'self'", "'unsafe-inline'"],
            'img-src' => ["'self'", 'data:', 'blob:', 'https:'],
            'font-src' => ["'self'", 'data:'],
            'connect-src' => ["'self'"],
            'frame-src' => ["'self'"],
            'object-src' => ["'none'"],
            'base-uri' => ["'self'"],
            // Checkout and payment retry redirect to the hosted payment pages after POST.
            'form-action' => ["'self'", 'https://checkout.stripe.com', 'https://www.paypal.com', 'https://www.sandbox.paypal.com'],
            'frame-ancestors' => ["'none'"],
        ];
        foreach ($this->extra as $directive => $sources) {
            $directives[$directive] = array_values(array_unique([...$directives[$directive] ?? ["'self'"], ...$sources]));
        }
        if ($request->isSecure()) {
            $directives['upgrade-insecure-requests'] = [];
        }

        $headers->set('Content-Security-Policy', implode('; ', array_map(
            static fn (string $name, array $sources): string => trim($name.' '.implode(' ', $sources)),
            array_keys($directives),
            $directives,
        )));
    }
}
