<?php

declare(strict_types=1);

namespace App\Customer\UI\Storefront;

use App\Customer\Domain\Address;
use App\Customer\Domain\Customer;
use App\Customer\UI\Storefront\Form\AddressType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_CUSTOMER')]
final class AddressController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    #[Route(path: ['de' => '/konto/adressen', 'en' => '/en/account/addresses'], name: 'customer_addresses', methods: ['GET'])]
    public function list(): Response
    {
        return $this->render('storefront/customer/account/addresses.html.twig', ['addresses' => $this->customer()->getAddresses()])->setPrivate();
    }

    #[Route(path: ['de' => '/konto/adressen/neu', 'en' => '/en/account/addresses/new'], name: 'customer_address_new', methods: ['GET', 'POST'])]
    #[Route(path: ['de' => '/konto/adressen/{id}', 'en' => '/en/account/addresses/{id}'], name: 'customer_address_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, ?string $id = null): Response
    {
        $customer = $this->customer();
        $address = null === $id ? new Address($customer) : $this->ownAddress($id);
        $form = $this->createForm(AddressType::class, $address);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $customer->addAddress($address);
            foreach ($customer->getAddresses() as $other) {
                if ($other !== $address) {
                    $other->setDefaultBilling($other->isDefaultBilling() && !$address->isDefaultBilling());
                    $other->setDefaultShipping($other->isDefaultShipping() && !$address->isDefaultShipping());
                }
            }
            $this->em->flush();
            $this->addFlash('success', 'address.saved');

            return $this->redirectToRoute('customer_addresses');
        }

        return $this->render('storefront/customer/account/address_form.html.twig', ['form' => $form, 'is_new' => null === $id]);
    }

    #[Route(path: ['de' => '/konto/adressen/{id}/loeschen', 'en' => '/en/account/addresses/{id}/delete'], name: 'customer_address_delete', methods: ['POST'])]
    public function delete(Request $request, string $id): RedirectResponse
    {
        if ($this->isCsrfTokenValid('delete_address', $request->request->getString('_token'))) {
            $this->customer()->removeAddress($this->ownAddress($id));
            $this->em->flush();
            $this->addFlash('success', 'address.deleted');
        }

        return $this->redirectToRoute('customer_addresses');
    }

    private function ownAddress(string $id): Address
    {
        foreach ($this->customer()->getAddresses() as $address) {
            if ($address->getId()->toRfc4122() === $id) {
                return $address;
            }
        }
        throw $this->createNotFoundException();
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
