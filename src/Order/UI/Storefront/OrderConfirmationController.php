<?php

declare(strict_types=1);

namespace App\Order\UI\Storefront;

use App\Order\Application\DigitalDelivery;
use App\Order\Domain\Order;
use App\Payment\Application\PaymentProcessor;
use App\Payment\Domain\Payment;
use App\Settings\Application\ShopSettingsProvider;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Thank-you page, reachable through the order's secret access token (guests included).
 */
final class OrderConfirmationController extends AbstractController
{
    #[Route(path: ['de' => '/bestellung/{token}', 'en' => '/en/order/{token}'], name: 'order_confirmation', requirements: ['token' => '[a-f0-9]{48}'], methods: ['GET'])]
    public function __invoke(string $token, EntityManagerInterface $em, PaymentProcessor $payments, ShopSettingsProvider $settings, DigitalDelivery $digital): Response
    {
        $order = $em->getRepository(Order::class)->findOneBy(['accessToken' => $token]);
        if (!$order instanceof Order) {
            throw $this->createNotFoundException();
        }
        $payment = $payments->latestPayment($order);

        $response = $this->render('storefront/order/confirmation.html.twig', [
            'order' => $order,
            'payment' => $payment,
            'awaiting_webhook' => $payment instanceof Payment && 'open' === $payment->getState() && 'prepayment' !== $payment->getGateway() && null !== $payment->getExternalId(),
            'settings' => $settings->get(),
            'downloads' => $digital->downloads($order),
            'license_keys' => $digital->licenseKeys($order),
        ]);
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response->setPrivate();
    }
}
