<?php

declare(strict_types=1);

namespace App\Admin\UI\Controller;

use App\Admin\Domain\AdminUser;
use Doctrine\ORM\EntityManagerInterface;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\SvgWriter;
use Psr\Clock\ClockInterface;
use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\Totp\TotpAuthenticatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

final class SecurityController extends AbstractController
{
    #[Route('/%symfostore.admin_path%/login', name: 'admin_login', methods: ['GET', 'POST'])]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        if ($this->getUser() instanceof AdminUser) {
            return $this->redirectToRoute('admin');
        }

        return $this->render('@EasyAdmin/page/login.html.twig', [
            'error' => $authenticationUtils->getLastAuthenticationError(),
            'last_username' => $authenticationUtils->getLastUsername(),
            'page_title' => 'SymfoStore Admin',
            'csrf_token_intention' => 'admin_authenticate',
            'target_path' => $this->generateUrl('admin'),
            'username_label' => 'admin.login.email',
            'password_label' => 'admin.login.password',
            'sign_in_label' => 'admin.login.submit',
            'translation_domain' => 'messages',
            'remember_me_enabled' => false,
        ]);
    }

    #[Route('/%symfostore.admin_path%/logout', name: 'admin_logout', methods: ['GET'])]
    public function logout(): never
    {
        throw new \LogicException('Handled by the admin firewall.');
    }

    /**
     * Mandatory TOTP enrolment: shows a QR code and activates 2FA once a valid code was entered.
     */
    #[Route('/%symfostore.admin_path%/2fa-setup', name: 'admin_totp_setup', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_BACKOFFICE')]
    public function totpSetup(Request $request, TotpAuthenticatorInterface $totp, EntityManagerInterface $em, ClockInterface $clock): Response
    {
        $user = $this->getUser();
        if (!$user instanceof AdminUser) {
            throw $this->createAccessDeniedException();
        }
        if ($user->isTotpAuthenticationEnabled()) {
            return $this->redirectToRoute('admin');
        }

        if (!$user->hasTotpSecret()) {
            $user->beginTotpEnrolment($totp->generateSecret());
            $em->flush();
        }

        $error = null;
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('admin_totp_setup', (string) $request->request->get('_token'))) {
                $error = 'admin.totp.invalid_csrf';
            } elseif ($totp->checkCode($user, preg_replace('/\s+/', '', (string) $request->request->get('code')) ?? '')) {
                $user->confirmTotp($clock->now());
                $em->flush();
                $this->addFlash('success', 'admin.totp.enabled');

                return $this->redirectToRoute('admin');
            } else {
                $error = 'admin.totp.invalid_code';
            }
        }

        $content = $totp->getQRContent($user);
        $qr = (new Builder(writer: new SvgWriter(), data: $content, size: 240, margin: 8))->build();

        return $this->render('admin/security/totp_setup.html.twig', [
            'qr_data_uri' => $qr->getDataUri(),
            'secret' => $user->getTotpAuthenticationConfiguration()?->getSecret(),
            'error' => $error,
        ]);
    }
}
