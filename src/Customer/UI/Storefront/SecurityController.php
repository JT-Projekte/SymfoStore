<?php

declare(strict_types=1);

namespace App\Customer\UI\Storefront;

use App\Customer\Domain\Customer;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

final class SecurityController extends AbstractController
{
    #[Route(path: ['de' => '/anmelden', 'en' => '/en/login'], name: 'customer_login', methods: ['GET'])]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        if ($this->getUser() instanceof Customer) {
            return $this->redirectToRoute('customer_account');
        }

        return $this->render('storefront/customer/login.html.twig', [
            'last_username' => $authenticationUtils->getLastUsername(),
            'error' => $authenticationUtils->getLastAuthenticationError(),
        ]);
    }

    #[Route(path: '/login-check', name: 'customer_login_check', methods: ['POST'])]
    public function loginCheck(): never
    {
        throw new \LogicException('Handled by the main firewall.');
    }

    #[Route(path: '/logout', name: 'customer_logout', methods: ['GET'])]
    public function logout(): never
    {
        throw new \LogicException('Handled by the main firewall.');
    }
}
