<?php

declare(strict_types=1);

namespace App\Order\UI\Storefront;

use App\Customer\Domain\Customer;
use App\Order\Application\WithdrawalService;
use App\Order\Domain\Order;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

/**
 * Electronic withdrawal function ("Vertrag widerrufen"), reachable from the footer for guests
 * (order number + e-mail) and from the order page in the customer account.
 */
final class WithdrawalController extends AbstractController
{
    private const string SESSION_KEY = 'withdrawal_order';

    public function __construct(
        private readonly WithdrawalService $withdrawals,
        private readonly EntityManagerInterface $em,
    ) {
    }

    #[Route(path: ['de' => '/widerruf', 'en' => '/en/withdrawal'], name: 'withdrawal_start', methods: ['GET', 'POST'])]
    public function start(Request $request, #[Target('withdrawal.limiter')] RateLimiterFactoryInterface $limiter): Response
    {
        $customer = $this->getUser();
        $error = null;
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('withdrawal', $request->request->getString('_token'))) {
                $error = 'flash.invalid_csrf';
            } elseif (!$limiter->create($request->getClientIp() ?? 'unknown')->consume()->isAccepted()) {
                $error = 'flash.too_many_requests';
            } else {
                $order = $this->withdrawals->findOrderForGuest($request->request->getString('number'), $request->request->getString('email'));
                if (!$order instanceof Order) {
                    $error = 'withdrawal.error.not_found';
                } else {
                    $request->getSession()->set(self::SESSION_KEY, $order->getId()->toRfc4122());

                    return $this->redirectToRoute('withdrawal_declare');
                }
            }
        }

        $response = $this->render('storefront/withdrawal/start.html.twig', [
            'error' => $error,
            'logged_in' => $customer instanceof Customer,
        ], new Response(null, null !== $error ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
        $response->headers->set('X-Robots-Tag', 'noindex');

        return $response;
    }

    #[Route(path: ['de' => '/konto/bestellungen/{number}/widerrufen', 'en' => '/en/account/orders/{number}/withdraw'], name: 'account_withdrawal', requirements: ['number' => '[A-Za-z0-9-]+'], methods: ['GET'])]
    public function fromAccount(Request $request, string $number): RedirectResponse
    {
        $customer = $this->getUser();
        if (!$customer instanceof Customer) {
            return $this->redirectToRoute('customer_login');
        }
        $order = $this->em->getRepository(Order::class)->findOneBy(['number' => $number, 'customer' => $customer]);
        if (!$order instanceof Order) {
            throw $this->createNotFoundException();
        }
        $request->getSession()->set(self::SESSION_KEY, $order->getId()->toRfc4122());

        return $this->redirectToRoute('withdrawal_declare');
    }

    #[Route(path: ['de' => '/widerruf/erklaeren', 'en' => '/en/withdrawal/declare'], name: 'withdrawal_declare', methods: ['GET', 'POST'])]
    public function declare(Request $request): Response
    {
        $orderId = $request->getSession()->get(self::SESSION_KEY);
        $order = \is_string($orderId) && Uuid::isValid($orderId) ? $this->em->find(Order::class, Uuid::fromString($orderId)) : null;
        if (!$order instanceof Order) {
            return $this->redirectToRoute('withdrawal_start');
        }

        $items = $this->withdrawals->withdrawableItems($order);
        $error = null;
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('withdrawal', $request->request->getString('_token'))) {
                $error = 'flash.invalid_csrf';
            } else {
                $quantities = [];
                foreach ($request->request->all('quantities') as $itemId => $quantity) {
                    if (\is_string($itemId) && is_numeric($quantity)) {
                        $quantities[$itemId] = (int) $quantity;
                    }
                }
                try {
                    $return = $this->withdrawals->declare($order, $quantities, $request->request->getString('reason'), $this->getUser() instanceof Customer ? 'account' : 'guest');
                    $request->getSession()->remove(self::SESSION_KEY);

                    return $this->render('storefront/withdrawal/done.html.twig', ['order' => $order, 'return' => $return]);
                } catch (\DomainException $e) {
                    $error = $e->getMessage();
                }
            }
        }

        $response = $this->render('storefront/withdrawal/declare.html.twig', [
            'order' => $order,
            'items' => $items,
            'error' => $error,
            'within_period' => $this->withdrawals->isProbablyWithinPeriod($order),
        ], new Response(null, null !== $error ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
        $response->headers->set('X-Robots-Tag', 'noindex');

        return $response->setPrivate();
    }
}
