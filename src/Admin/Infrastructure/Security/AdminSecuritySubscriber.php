<?php

declare(strict_types=1);

namespace App\Admin\Infrastructure\Security;

use App\Admin\Domain\AdminUser;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

/**
 * - Two-factor authentication is mandatory: admins without a confirmed TOTP secret
 *   are sent to the enrolment page before they can use the admin.
 * - Applies the admin's preferred locale to admin requests.
 * - Records the last login.
 */
final readonly class AdminSecuritySubscriber implements EventSubscriberInterface
{
    private const array ALLOWED_ROUTES = ['admin_totp_setup', 'admin_logout', 'admin_login', 'admin_2fa_login', 'admin_2fa_login_check'];

    public function __construct(
        private TokenStorageInterface $tokenStorage,
        private UrlGeneratorInterface $urlGenerator,
        private EntityManagerInterface $em,
        private ClockInterface $clock,
        #[Autowire('%symfostore.admin_path%')]
        private string $adminPath,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            // After the firewall (priority 8) has authenticated the request.
            KernelEvents::REQUEST => ['onRequest', 0],
            LoginSuccessEvent::class => 'onLoginSuccess',
        ];
    }

    public function onRequest(RequestEvent $event): void
    {
        // Only admin requests: reading the token elsewhere would mark the storefront
        // session as used and make every catalog page uncacheable.
        $path = $event->getRequest()->getPathInfo();
        if (!$event->isMainRequest() || $path !== '/'.$this->adminPath && !str_starts_with($path, '/'.$this->adminPath.'/')) {
            return;
        }

        $user = $this->tokenStorage->getToken()?->getUser();
        if (!$user instanceof AdminUser) {
            return;
        }

        $request = $event->getRequest();
        $request->setLocale($user->getLocale());

        $route = (string) $request->attributes->get('_route');
        if ($user->isTotpAuthenticationEnabled() || \in_array($route, self::ALLOWED_ROUTES, true) || str_starts_with($route, '_')) {
            return;
        }

        $event->setResponse(new RedirectResponse($this->urlGenerator->generate('admin_totp_setup')));
    }

    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        $user = $event->getUser();
        if ($user instanceof AdminUser) {
            $user->recordLogin($this->clock->now());
            $this->em->flush();
        }
    }
}
