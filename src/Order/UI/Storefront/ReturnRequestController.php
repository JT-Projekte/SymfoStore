<?php

declare(strict_types=1);

namespace App\Order\UI\Storefront;

use App\Customer\Domain\Customer;
use App\Order\Application\ReturnRequests;
use App\Order\Domain\Order;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_CUSTOMER')]
final class ReturnRequestController extends AbstractController
{
    #[Route(path: ['de' => '/konto/bestellungen/{number}/retoure', 'en' => '/en/account/orders/{number}/return'], name: 'account_return_request', requirements: ['number' => '[A-Za-z0-9-]+'], methods: ['GET', 'POST'])]
    public function __invoke(Request $request, string $number, EntityManagerInterface $em, ReturnRequests $returns): Response
    {
        $order = $em->getRepository(Order::class)->findOneBy(['number' => $number, 'customer' => $this->getUser()]);
        if (!$order instanceof Order || !$this->getUser() instanceof Customer) {
            throw $this->createNotFoundException();
        }
        $error = null;
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('return_request', $request->request->getString('_token'))) {
                $error = 'flash.invalid_csrf';
            } else {
                $quantities = [];
                foreach ($request->request->all('quantities') as $itemId => $quantity) {
                    if (\is_string($itemId) && is_numeric($quantity)) {
                        $quantities[$itemId] = (int) $quantity;
                    }
                }
                try {
                    $returns->request($order, $quantities, $request->request->getString('reason'), $request->request->getString('comment'));
                    $this->addFlash('success', 'return.requested');

                    return $this->redirectToRoute('account_order', ['number' => $order->getNumber()]);
                } catch (\DomainException $e) {
                    $error = $e->getMessage();
                }
            }
        }

        return $this->render('storefront/customer/account/return_request.html.twig', [
            'order' => $order,
            'items' => $returns->returnableItems($order),
            'reasons' => ReturnRequests::REASONS,
            'error' => $error,
        ], new Response(null, null === $error ? 200 : 422))->setPrivate();
    }
}
