<?php

declare(strict_types=1);

namespace App\Customer\UI\Storefront;

use App\Customer\Domain\Customer;
use App\Customer\UI\Storefront\Form\ChangePasswordType;
use App\Shared\Application\Mail\ShopMailer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints as Assert;
use SymfonyCasts\Bundle\ResetPassword\Controller\ResetPasswordControllerTrait;
use SymfonyCasts\Bundle\ResetPassword\Exception\ResetPasswordExceptionInterface;
use SymfonyCasts\Bundle\ResetPassword\ResetPasswordHelperInterface;

final class ResetPasswordController extends AbstractController
{
    use ResetPasswordControllerTrait;

    public function __construct(
        private readonly ResetPasswordHelperInterface $resetPasswordHelper,
        private readonly EntityManagerInterface $em,
    ) {
    }

    #[Route(path: ['de' => '/passwort-vergessen', 'en' => '/en/forgot-password'], name: 'customer_reset_request', methods: ['GET', 'POST'])]
    public function request(
        Request $request,
        ShopMailer $mailer,
        #[Target('password_reset.limiter')]
        RateLimiterFactoryInterface $limiter,
    ): Response {
        $form = $this->createFormBuilder()
            ->add('email', EmailType::class, ['label' => 'customer.field.email', 'constraints' => [new Assert\NotBlank(), new Assert\Email()]])
            ->getForm();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (!$limiter->create($request->getClientIp() ?? 'unknown')->consume()->isAccepted()) {
                $this->addFlash('error', 'flash.too_many_requests');

                return $this->redirectToRoute('customer_reset_request');
            }

            $customer = $this->em->getRepository(Customer::class)->findOneBy(['email' => Customer::normalizeEmail((string) $form->get('email')->getData())]);
            // Never reveal whether an account exists.
            if ($customer instanceof Customer) {
                try {
                    $token = $this->resetPasswordHelper->generateResetToken($customer);
                    $mailer->send($customer->getEmail(), 'email.reset_password.subject', 'customer/reset_password', [
                        'resetUrl' => $this->generateUrl('customer_reset_password', ['token' => $token->getToken()], 0),
                        'expiresAtMessageKey' => $token->getExpirationMessageKey(),
                        'expiresAtMessageData' => $token->getExpirationMessageData(),
                    ], $customer->getLocale());
                } catch (ResetPasswordExceptionInterface) {
                    // Throttled: behave exactly like the success case.
                }
            }

            return $this->redirectToRoute('customer_reset_check_email');
        }

        return $this->render('storefront/customer/reset_request.html.twig', ['form' => $form]);
    }

    #[Route(path: ['de' => '/passwort-vergessen/gesendet', 'en' => '/en/forgot-password/sent'], name: 'customer_reset_check_email', methods: ['GET'])]
    public function checkEmail(): Response
    {
        return $this->render('storefront/customer/reset_check_email.html.twig');
    }

    #[Route(path: ['de' => '/passwort-zuruecksetzen/{token}', 'en' => '/en/reset-password/{token}'], name: 'customer_reset_password', defaults: ['token' => null], methods: ['GET', 'POST'])]
    public function reset(Request $request, UserPasswordHasherInterface $hasher, ?string $token = null): Response
    {
        if (null !== $token) {
            // Keep the token out of the URL (referrer leaks): store it in the session and redirect.
            $this->storeTokenInSession($token);

            return $this->redirectToRoute('customer_reset_password');
        }

        $token = $this->getTokenFromSession();
        if (null === $token) {
            throw $this->createNotFoundException();
        }

        try {
            $customer = $this->resetPasswordHelper->validateTokenAndFetchUser($token);
        } catch (ResetPasswordExceptionInterface $e) {
            $this->addFlash('error', $e->getReason());

            return $this->redirectToRoute('customer_reset_request');
        }
        \assert($customer instanceof Customer);

        $form = $this->createForm(ChangePasswordType::class, null, ['require_current' => false]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->resetPasswordHelper->removeResetRequest($token);
            $customer->setPassword($hasher->hashPassword($customer, (string) $form->get('plainPassword')->getData()));
            $this->em->flush();
            $this->cleanSessionAfterReset();
            $this->addFlash('success', 'customer.reset.success');

            return $this->redirectToRoute('customer_login');
        }

        return $this->render('storefront/customer/reset_password.html.twig', ['form' => $form]);
    }
}
