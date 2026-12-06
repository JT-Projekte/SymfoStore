<?php

declare(strict_types=1);

namespace App\Inventory\UI\Storefront;

use App\Catalog\Domain\ProductVariant;
use App\Inventory\Application\StockNotifications;
use App\Inventory\Domain\StockNotification;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class StockNotificationController extends AbstractController
{
    public function __construct(private readonly StockNotifications $notifications)
    {
    }

    #[Route(path: ['de' => '/verfuegbarkeit', 'en' => '/en/back-in-stock'], name: 'stock_notification_request', methods: ['POST'])]
    public function request(Request $request, ValidatorInterface $validator, #[Target('stock_notify.limiter')] RateLimiterFactoryInterface $limiter): Response
    {
        $variant = $this->notifications->findVariant($request->request->getString('variant'));
        $email = trim($request->request->getString('email'));
        $error = null;
        if (!$this->isCsrfTokenValid('stock_notify', $request->request->getString('_token'))) {
            $error = 'flash.invalid_csrf';
        } elseif (!$variant instanceof ProductVariant) {
            throw $this->createNotFoundException();
        } elseif (\count($validator->validate($email, [new Assert\NotBlank(), new Assert\Email()])) > 0) {
            $error = 'stock.notify_invalid_email';
        } elseif (!$limiter->create($request->getClientIp() ?? 'unknown')->consume()->isAccepted()) {
            $error = 'flash.too_many_requests';
        } else {
            $this->notifications->request($variant, $email, $request->getLocale());
        }

        $response = $this->render('storefront/stock/requested.html.twig', ['error' => $error, 'email' => $email], new Response(null, null === $error ? 200 : 422));
        $response->headers->set('X-Robots-Tag', 'noindex');

        return $response;
    }

    #[Route(path: ['de' => '/verfuegbarkeit/bestaetigen/{token}', 'en' => '/en/back-in-stock/confirm/{token}'], name: 'stock_notification_confirm', requirements: ['token' => '[a-f0-9]{64}'], methods: ['GET'])]
    public function confirm(string $token): Response
    {
        $notification = $this->notifications->confirm($token);
        $response = $this->render('storefront/stock/confirmed.html.twig', ['ok' => $notification instanceof StockNotification], new Response(null, $notification instanceof StockNotification ? 200 : 404));
        $response->headers->set('X-Robots-Tag', 'noindex');

        return $response;
    }
}
