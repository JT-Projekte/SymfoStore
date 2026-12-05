<?php

declare(strict_types=1);

namespace App\Customer\UI\Storefront;

use App\Customer\Application\CustomerRegistration;
use App\Customer\Application\RegistrationData;
use App\Customer\Domain\Customer;
use App\Customer\UI\Storefront\Form\RegistrationType;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use SymfonyCasts\Bundle\VerifyEmail\Exception\VerifyEmailExceptionInterface;
use SymfonyCasts\Bundle\VerifyEmail\VerifyEmailHelperInterface;

final class RegistrationController extends AbstractController
{
    #[Route(path: ['de' => '/registrieren', 'en' => '/en/register'], name: 'customer_register', methods: ['GET', 'POST'])]
    public function register(
        Request $request,
        CustomerRegistration $registration,
        #[Target('registration.limiter')]
        RateLimiterFactoryInterface $registrationLimiter,
    ): Response {
        if ($this->getUser() instanceof Customer) {
            return $this->redirectToRoute('customer_account');
        }

        $data = new RegistrationData();
        $form = $this->createForm(RegistrationType::class, $data);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            if (!$registrationLimiter->create($request->getClientIp() ?? 'unknown')->consume()->isAccepted()) {
                $this->addFlash('error', 'flash.too_many_requests');

                return $this->redirectToRoute('customer_register');
            }
            if ($form->isValid()) {
                $registration->register($data, $request->getLocale());

                return $this->render('storefront/customer/register_done.html.twig', ['email' => $data->email]);
            }
        }

        return $this->render('storefront/customer/register.html.twig', ['form' => $form], new Response(null, $form->isSubmitted() ? 422 : 200));
    }

    #[Route(path: ['de' => '/registrieren/bestaetigen', 'en' => '/en/register/verify'], name: 'customer_verify_email', methods: ['GET'])]
    public function verify(Request $request, VerifyEmailHelperInterface $helper, EntityManagerInterface $em, ClockInterface $clock): RedirectResponse
    {
        $customer = $em->getRepository(Customer::class)->find((string) $request->query->get('id'));
        if (!$customer instanceof Customer) {
            $this->addFlash('error', 'customer.verify.invalid');

            return $this->redirectToRoute('customer_login');
        }

        try {
            $helper->validateEmailConfirmationFromRequest($request, $customer->getId()->toRfc4122(), $customer->getEmail());
        } catch (VerifyEmailExceptionInterface $e) {
            $this->addFlash('error', $e->getReason());

            return $this->redirectToRoute('customer_login');
        }

        $customer->markVerified($clock->now());
        $em->flush();
        $this->addFlash('success', 'customer.verify.success');

        return $this->redirectToRoute('customer_login');
    }
}
