<?php

declare(strict_types=1);

namespace App\Payment\UI\Storefront;

use App\Order\Domain\Order;
use App\Payment\Application\Gateway\InvalidWebhook;
use App\Payment\Application\Gateway\PaymentUrls;
use App\Payment\Application\PaymentProcessor;
use App\Payment\Domain\Payment;
use App\Payment\Domain\PaymentMethod;
use App\Payment\Infrastructure\Gateway\TestGateway;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Uid\Uuid;

final class PaymentController extends AbstractController
{
    public function __construct(
        private readonly PaymentProcessor $payments,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * Provider notifications. The only place where online payments become "paid".
     */
    #[Route(path: '/payment/webhook/{gateway}', name: 'payment_webhook', requirements: ['gateway' => '[a-z0-9_]+'], methods: ['POST'])]
    public function webhook(Request $request, string $gateway): Response
    {
        try {
            $this->payments->handleWebhook($gateway, $request);
        } catch (InvalidWebhook $e) {
            $this->logger->warning('Rejected payment webhook.', ['gateway' => $gateway, 'reason' => $e->getMessage()]);

            return new Response('invalid', Response::HTTP_BAD_REQUEST);
        }

        return new Response('ok');
    }

    #[Route(path: ['de' => '/zahlung/{token}/zurueck', 'en' => '/en/payment/{token}/return'], name: 'payment_return', requirements: ['token' => '[a-f0-9]{48}'], methods: ['GET'])]
    public function return(Request $request, string $token): RedirectResponse
    {
        $order = $this->order($token);
        $payment = $this->payments->latestPayment($order);
        if ($payment instanceof Payment) {
            $this->payments->handleReturn($payment, $request);
        }

        return $this->redirectToRoute('order_confirmation', ['token' => $token]);
    }

    #[Route(path: ['de' => '/zahlung/{token}/abgebrochen', 'en' => '/en/payment/{token}/cancelled'], name: 'payment_cancel', requirements: ['token' => '[a-f0-9]{48}'], methods: ['GET'])]
    public function cancel(string $token): RedirectResponse
    {
        $this->addFlash('warning', 'payment.cancelled_by_customer');

        return $this->redirectToRoute('order_confirmation', ['token' => $token]);
    }

    /**
     * Starts a new payment attempt for an unpaid order (e.g. after the customer aborted).
     */
    #[Route(path: ['de' => '/zahlung/{token}/erneut', 'en' => '/en/payment/{token}/retry'], name: 'payment_retry', requirements: ['token' => '[a-f0-9]{48}'], methods: ['POST'])]
    public function retry(Request $request, string $token): RedirectResponse
    {
        $order = $this->order($token);
        if (!$this->isCsrfTokenValid('payment_retry', $request->request->getString('_token')) || 'new' !== $order->getState()) {
            return $this->redirectToRoute('order_confirmation', ['token' => $token]);
        }
        $latest = $this->payments->latestPayment($order);
        $method = $this->payments->method($order->getPaymentMethodCode());
        if (!$method instanceof PaymentMethod || !$latest instanceof Payment || 'open' !== $latest->getState()) {
            return $this->redirectToRoute('order_confirmation', ['token' => $token]);
        }

        $redirect = $this->payments->start($latest, new PaymentUrls(
            $this->generateUrl('payment_return', ['token' => $token], UrlGeneratorInterface::ABSOLUTE_URL),
            $this->generateUrl('payment_cancel', ['token' => $token], UrlGeneratorInterface::ABSOLUTE_URL),
            $this->generateUrl('payment_webhook', ['gateway' => $latest->getGateway()], UrlGeneratorInterface::ABSOLUTE_URL),
        ));

        return null === $redirect ? $this->redirectToRoute('order_confirmation', ['token' => $token]) : $this->redirect($redirect);
    }

    /**
     * Hosted page of the test gateway (development, demos, e2e tests).
     */
    #[Route(path: '/zahlung/test/{payment}', name: 'payment_test_page', methods: ['GET', 'POST'])]
    public function testPage(Request $request, string $payment, TestGateway $gateway): Response
    {
        if (!$gateway->isAvailable() || !Uuid::isValid($payment) || !hash_equals($gateway->sign($payment), $request->query->getString('signature'))) {
            throw $this->createNotFoundException();
        }
        $entity = $this->em->find(Payment::class, Uuid::fromString($payment));
        if (!$entity instanceof Payment) {
            throw $this->createNotFoundException();
        }
        $token = $entity->getOrder()->getAccessToken();

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('payment_test', $request->request->getString('_token'))) {
                throw $this->createAccessDeniedException();
            }
            $success = 'success' === $request->request->getString('result');
            $payload = json_encode(['id' => 'evt_'.Uuid::v4()->toBase58(), 'type' => $success ? 'payment.succeeded' : 'payment.failed', 'payment' => $payment], \JSON_THROW_ON_ERROR);
            $webhook = Request::create('/payment/webhook/test', 'POST', server: ['HTTP_X_TEST_SIGNATURE' => $gateway->sign($payload), 'CONTENT_TYPE' => 'application/json'], content: $payload);
            $this->payments->handleWebhook('test', $webhook);

            return $this->redirectToRoute($success ? 'payment_return' : 'payment_cancel', ['token' => $token]);
        }

        return $this->render('storefront/payment/test_gateway.html.twig', ['payment' => $entity]);
    }

    private function order(string $token): Order
    {
        $order = $this->em->getRepository(Order::class)->findOneBy(['accessToken' => $token]);
        if (!$order instanceof Order) {
            throw $this->createNotFoundException();
        }

        return $order;
    }
}
