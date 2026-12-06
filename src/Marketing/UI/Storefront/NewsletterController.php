<?php

declare(strict_types=1);

namespace App\Marketing\UI\Storefront;

use App\Customer\Domain\Customer;
use App\Marketing\Application\Newsletter;
use App\Marketing\Domain\NewsletterSubscriber;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class NewsletterController extends AbstractController
{
    public function __construct(private readonly Newsletter $newsletter)
    {
    }

    #[Route(path: ['de' => '/newsletter', 'en' => '/en/newsletter'], name: 'newsletter_subscribe', methods: ['POST'])]
    public function subscribe(Request $request, ValidatorInterface $validator, #[Target('newsletter.limiter')] RateLimiterFactoryInterface $limiter): Response
    {
        $email = trim($request->request->getString('email'));
        $error = null;
        if (!$this->isCsrfTokenValid('newsletter', $request->request->getString('_token'))) {
            $error = 'flash.invalid_csrf';
        } elseif (\count($validator->validate($email, [new Assert\NotBlank(), new Assert\Email()])) > 0) {
            $error = 'newsletter.invalid_email';
        } elseif (!$limiter->create($request->getClientIp() ?? 'unknown')->consume()->isAccepted()) {
            $error = 'flash.too_many_requests';
        } else {
            $this->newsletter->subscribe($email, $request->getLocale(), 'footer');
        }

        return $this->page('newsletter.check_mail', ['email' => $email], $error);
    }

    #[Route(path: ['de' => '/newsletter/bestaetigen/{token}', 'en' => '/en/newsletter/confirm/{token}'], name: 'newsletter_confirm', requirements: ['token' => '[a-f0-9]{64}'], methods: ['GET'])]
    public function confirm(Request $request, string $token): Response
    {
        $ok = $this->newsletter->confirm($token, $request->getClientIp()) instanceof NewsletterSubscriber;

        return $this->page($ok ? 'newsletter.confirmed' : 'newsletter.invalid_link', [], null, $ok ? 200 : 404);
    }

    /**
     * GET only asks – mail scanners that open links must not unsubscribe anybody.
     */
    #[Route(path: ['de' => '/newsletter/abmelden/{token}', 'en' => '/en/newsletter/unsubscribe/{token}'], name: 'newsletter_unsubscribe', requirements: ['token' => '[a-f0-9]{64}'], methods: ['GET', 'POST'])]
    public function unsubscribe(Request $request, string $token): Response
    {
        if ($request->isMethod('POST')) {
            $this->newsletter->unsubscribeByToken($token);

            return $this->page('newsletter.unsubscribed');
        }

        return $this->render('storefront/newsletter/unsubscribe.html.twig', ['token' => $token]);
    }

    #[Route(path: ['de' => '/konto/newsletter', 'en' => '/en/account/newsletter'], name: 'customer_newsletter', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_CUSTOMER')]
    public function account(Request $request): Response
    {
        $customer = $this->getUser();
        \assert($customer instanceof Customer);
        $subscriber = $this->newsletter->find($customer->getEmail());
        if ($request->isMethod('POST') && $this->isCsrfTokenValid('newsletter_account', $request->request->getString('_token'))) {
            if ($subscriber instanceof NewsletterSubscriber && NewsletterSubscriber::UNSUBSCRIBED !== $subscriber->getStatus()) {
                $this->newsletter->unsubscribe($subscriber);
                $this->addFlash('success', 'newsletter.unsubscribed');
            } else {
                $this->newsletter->subscribe($customer->getEmail(), $request->getLocale(), 'account');
                $this->addFlash('success', 'newsletter.check_mail_short');
            }

            return $this->redirectToRoute('customer_newsletter');
        }

        return $this->render('storefront/customer/account/newsletter.html.twig', ['subscriber' => $subscriber])->setPrivate();
    }

    /**
     * @param array<string, string> $parameters
     */
    private function page(string $message, array $parameters = [], ?string $error = null, int $status = 200): Response
    {
        $response = $this->render('storefront/newsletter/message.html.twig', [
            'message' => $message,
            'parameters' => $parameters,
            'error' => $error,
        ], new Response(null, null !== $error ? 422 : $status));
        $response->headers->set('X-Robots-Tag', 'noindex');

        return $response;
    }
}
