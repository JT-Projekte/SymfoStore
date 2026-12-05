<?php

declare(strict_types=1);

namespace App\Order\UI\Storefront;

use App\Catalog\Application\ProductFiles;
use App\Catalog\Domain\ProductFile;
use App\Customer\Domain\Customer;
use App\Order\Application\InvoiceIssuer;
use App\Order\Domain\CreditNote;
use App\Order\Domain\Invoice;
use App\Order\Domain\Order;
use App\Shipping\Application\ShipmentRecorder;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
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
    public function show(string $number, ShipmentRecorder $shipments, ProductFiles $files): Response
    {
        $order = $this->ownOrder($number);
        $downloads = [];
        if ($order->isPaid()) {
            foreach ($order->getItems() as $item) {
                if ($item->isDigital() && null !== $item->getProductId()) {
                    $downloads[$item->getId()->toRfc4122()] = $files->filesOf($item->getProductId());
                }
            }
        }

        return $this->render('storefront/customer/account/order.html.twig', [
            'order' => $order,
            'invoice' => $this->invoices->invoiceOf($order),
            'credit_notes' => $this->invoices->creditNotesOf($order),
            'shipments' => $shipments->shipmentsOf($order),
            'downloads' => $downloads,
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
     * Download of a purchased digital product (phase 4 adds expiring signed links for guests).
     */
    #[Route(path: ['de' => '/konto/download/{itemId}/{fileId}', 'en' => '/en/account/download/{itemId}/{fileId}'], name: 'account_download', methods: ['GET'])]
    public function download(string $itemId, string $fileId, ProductFiles $files): StreamedResponse
    {
        $file = $files->find($fileId);
        $item = null;
        foreach ($this->em->getRepository(Order::class)->findBy(['customer' => $this->customer()]) as $order) {
            if ($order->isPaid() && !$order->isCancelled()) {
                $item ??= $order->findItem($itemId);
            }
        }
        if (!$file instanceof ProductFile || null === $item || !$item->isDigital() || !$file->getProduct()->getId()->equals($item->getProductId() ?? Uuid::v4())) {
            throw $this->createNotFoundException();
        }

        $stream = $files->stream($file);
        $response = new StreamedResponse(static function () use ($stream): void {
            fpassthru($stream);
            fclose($stream);
        });
        $response->headers->set('Content-Type', $file->getMimeType());
        $response->headers->set('Content-Length', (string) $file->getSize());
        $response->headers->set('Content-Disposition', HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $file->getFilename()));

        return $response->setPrivate();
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
