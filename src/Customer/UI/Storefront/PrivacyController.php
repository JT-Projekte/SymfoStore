<?php

declare(strict_types=1);

namespace App\Customer\UI\Storefront;

use App\Customer\Application\CustomerDataExport;
use App\Customer\Domain\Customer;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_CUSTOMER')]
final class PrivacyController extends AbstractController
{
    #[Route(path: ['de' => '/konto/datenschutz', 'en' => '/en/account/privacy'], name: 'customer_privacy', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('storefront/customer/account/privacy.html.twig', ['customer' => $this->customer()])->setPrivate();
    }

    #[Route(path: ['de' => '/konto/datenschutz/export', 'en' => '/en/account/privacy/export'], name: 'customer_data_export', methods: ['POST'])]
    public function export(Request $request, CustomerDataExport $export): Response
    {
        if (!$this->isCsrfTokenValid('data_export', $request->request->getString('_token'))) {
            return $this->redirectToRoute('customer_privacy');
        }
        $response = new JsonResponse($export->export($this->customer()), json: false);
        $response->setEncodingOptions(\JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES);
        $response->headers->set('Content-Disposition', HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, 'meine-daten.json'));

        return $response->setPrivate();
    }

    /**
     * Records the deletion request; the merchant erases the account (orders are kept
     * anonymised as long as commercial/tax retention periods require).
     */
    #[Route(path: ['de' => '/konto/datenschutz/loeschen', 'en' => '/en/account/privacy/delete'], name: 'customer_delete_request', methods: ['POST'])]
    public function requestDeletion(Request $request, EntityManagerInterface $em, ClockInterface $clock): RedirectResponse
    {
        if ($this->isCsrfTokenValid('delete_account', $request->request->getString('_token'))) {
            $this->customer()->requestDeletion($clock->now());
            $em->flush();
            $this->addFlash('success', 'account.deletion_requested');
        }

        return $this->redirectToRoute('customer_privacy');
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
