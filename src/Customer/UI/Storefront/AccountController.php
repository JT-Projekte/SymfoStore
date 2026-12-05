<?php

declare(strict_types=1);

namespace App\Customer\UI\Storefront;

use App\Customer\Domain\Customer;
use App\Customer\UI\Storefront\Form\ChangePasswordType;
use App\Customer\UI\Storefront\Form\ProfileType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_CUSTOMER')]
final class AccountController extends AbstractController
{
    #[Route(path: ['de' => '/konto', 'en' => '/en/account'], name: 'customer_account', methods: ['GET'])]
    public function overview(): Response
    {
        return $this->render('storefront/customer/account/overview.html.twig', ['customer' => $this->customer()]);
    }

    #[Route(path: ['de' => '/konto/profil', 'en' => '/en/account/profile'], name: 'customer_profile', methods: ['GET', 'POST'])]
    public function profile(Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(ProfileType::class, $this->customer());
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'customer.profile.saved');

            return $this->redirectToRoute('customer_profile');
        }

        return $this->render('storefront/customer/account/profile.html.twig', ['form' => $form]);
    }

    #[Route(path: ['de' => '/konto/passwort', 'en' => '/en/account/password'], name: 'customer_password', methods: ['GET', 'POST'])]
    public function password(Request $request, EntityManagerInterface $em, UserPasswordHasherInterface $hasher): Response
    {
        $customer = $this->customer();
        $form = $this->createForm(ChangePasswordType::class);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $customer->setPassword($hasher->hashPassword($customer, (string) $form->get('plainPassword')->getData()));
            $em->flush();
            $this->addFlash('success', 'customer.password.changed');

            return $this->redirectToRoute('customer_account');
        }

        return $this->render('storefront/customer/account/password.html.twig', ['form' => $form]);
    }

    private function customer(): Customer
    {
        $user = $this->getUser();
        if (!$user instanceof Customer) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }
}
