<?php

declare(strict_types=1);

namespace App\Order\UI\Storefront;

use App\Catalog\Domain\Review;
use App\Customer\Domain\Customer;
use App\Order\Application\DigitalDelivery;
use App\Order\Application\EInvoice;
use App\Order\Application\InvoiceIssuer;
use App\Order\Domain\CreditNote;
use App\Order\Domain\Invoice;
use App\Order\Domain\Order;
use App\Order\Domain\OrderItem;
use App\Shipping\Application\ShipmentRecorder;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;

#[IsGranted('ROLE_CUSTOMER')]
final class AccountOrderController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly InvoiceIssuer $invoices,
    ) {
    }

    #[Route(path: ['de' => '/konto/bestellungen', 'en' => '/en/account/orders'], name: 'account_orders', methods: ['GET'])]
    public function list(): Response
    {
        $orders = $this->em->getRepository(Order::class)->findBy(['customer' => $this->customer()], ['placedAt' => 'DESC'], 100);

        return $this->render('storefront/customer/account/orders.html.twig', ['orders' => $orders])->setPrivate();
    }

    #[Route(path: ['de' => '/konto/bestellungen/{number}', 'en' => '/en/account/orders/{number}'], name: 'account_order', requirements: ['number' => '[A-Za-z0-9-]+'], methods: ['GET'])]
    public function show(string $number, ShipmentRecorder $shipments, DigitalDelivery $digital): Response
    {
        $order = $this->ownOrder($number);

        return $this->render('storefront/customer/account/order.html.twig', [
            'order' => $order,
            'invoice' => $this->invoices->invoiceOf($order),
            'credit_notes' => $this->invoices->creditNotesOf($order),
            'shipments' => $shipments->shipmentsOf($order),
            'downloads' => $digital->downloads($order),
            'license_keys' => $digital->licenseKeys($order),
            'reviewed' => array_map(
                static fn (Review $r): string => $r->getOrderItemId()->toRfc4122(),
                $this->em->getRepository(Review::class)->findBy(['orderItemId' => array_map(static fn (OrderItem $i): Uuid => $i->getId(), $order->getItems()->toArray())]),
            ),
        ])->setPrivate();
    }

    #[Route(path: ['de' => '/konto/dokument/{id}', 'en' => '/en/account/document/{id}'], name: 'account_document', methods: ['GET'])]
    public function document(string $id): Response
    {
        if (!Uuid::isValid($id)) {
            throw $this->createNotFoundException();
        }
        $document = $this->em->find(Invoice::class, Uuid::fromString($id)) ?? $this->em->find(CreditNote::class, Uuid::fromString($id));
        if (!$document instanceof Invoice && !$document instanceof CreditNote) {
            throw $this->createNotFoundException();
        }
        if ($document->getOrder()->getCustomer() !== $this->customer()) {
            throw $this->createNotFoundException();
        }

        $response = new Response($this->invoices->readPdf($document));
        $response->headers->set('Content-Type', 'application/pdf');
        $response->headers->set('Content-Disposition', HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $document->getNumber().'.pdf'));

        return $response->setPrivate();
    }

    /**
     * XRechnung (EN 16931 CII XML) of an own invoice, e.g. for accounting software.
     */
    #[Route(path: ['de' => '/konto/dokument/{id}/xrechnung', 'en' => '/en/account/document/{id}/xrechnung'], name: 'account_document_xrechnung', methods: ['GET'])]
    public function xrechnung(string $id, EInvoice $einvoice): Response
    {
        $invoice = Uuid::isValid($id) ? $this->em->find(Invoice::class, Uuid::fromString($id)) : null;
        if (!$invoice instanceof Invoice || $invoice->getOrder()->getCustomer() !== $this->customer()) {
            throw $this->createNotFoundException();
        }

        return new Response($einvoice->xrechnung($invoice), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $invoice->getNumber().'-xrechnung.xml'),
            'Cache-Control' => 'private',
        ]);
    }

    private function ownOrder(string $number): Order
    {
        $order = $this->em->getRepository(Order::class)->findOneBy(['number' => $number, 'customer' => $this->customer()]);
        if (!$order instanceof Order) {
            throw $this->createNotFoundException();
        }

        return $order;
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
