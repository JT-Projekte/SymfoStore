<?php

declare(strict_types=1);

namespace App\Order\Application;

use App\Order\Domain\CreditNote;
use App\Order\Domain\Event\CreditNoteIssued;
use App\Order\Domain\Event\InvoiceIssued;
use App\Order\Domain\Invoice;
use App\Order\Domain\NumberSequence;
use App\Order\Domain\Order;
use App\Order\Domain\OrderHistoryEntry;
use App\Shared\Application\Pdf\PdfRendererInterface;
use App\Shared\Domain\Money;
use Doctrine\ORM\EntityManagerInterface;
use League\Flysystem\FilesystemOperator;
use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Issues invoices and credit notes: gapless number, immutable data snapshot, PDF in the
 * private storage (outside the web root). Runs inside a transaction (number lock).
 */
final readonly class InvoiceIssuer
{
    public function __construct(
        private EntityManagerInterface $em,
        private NumberGenerator $numbers,
        private DocumentBuilder $documents,
        private PdfRendererInterface $pdf,
        #[Target('private.storage')]
        private FilesystemOperator $storage,
        private ClockInterface $clock,
    ) {
    }

    public function invoiceOf(Order $order): ?Invoice
    {
        return $this->em->getRepository(Invoice::class)->findOneBy(['order' => $order]);
    }

    /**
     * Idempotent: returns the existing invoice when the order already has one.
     */
    public function issueInvoice(Order $order): Invoice
    {
        $existing = $this->invoiceOf($order);
        if ($existing instanceof Invoice) {
            return $existing;
        }

        return $this->em->wrapInTransaction(function () use ($order): Invoice {
            $now = $this->clock->now();
            $number = $this->numbers->next(NumberSequence::INVOICE);
            $document = $this->documents->invoice($order, $number, $now);
            $path = \sprintf('invoices/%s/%s.pdf', $now->format('Y'), $number);
            $this->storage->write($path, $this->pdf->render('pdf/invoice.html.twig', ['doc' => $document, 'type' => 'invoice']));

            $invoice = new Invoice($order, $number, $now, $order->getCurrency(), $order->getTotal()->amount(), $order->getTaxTotal()->amount(), $document, $path);
            $this->em->persist($invoice);
            $order->log(OrderHistoryEntry::TYPE_DOCUMENT, 'history.invoice_issued', $now, 'system', ['number' => $number]);
            $order->record(new InvoiceIssued($order->getId()->toRfc4122(), $order->getNumber(), $invoice->getId()->toRfc4122()));
            $this->em->flush();

            return $invoice;
        });
    }

    public function issueCreditNote(Order $order, Money $amount, string $reason): CreditNote
    {
        return $this->em->wrapInTransaction(function () use ($order, $amount, $reason): CreditNote {
            $now = $this->clock->now();
            $invoice = $this->invoiceOf($order);
            $number = $this->numbers->next(NumberSequence::CREDIT_NOTE);
            $document = $this->documents->creditNote($order, $number, $now, $amount, $reason, $invoice?->getNumber());
            $path = \sprintf('credit-notes/%s/%s.pdf', $now->format('Y'), $number);
            $this->storage->write($path, $this->pdf->render('pdf/invoice.html.twig', ['doc' => $document, 'type' => 'credit_note']));

            $creditNote = new CreditNote($order, $invoice, $number, $now, $order->getCurrency(), $amount->amount(), (int) $document['taxTotal'], $reason, $document, $path);
            $this->em->persist($creditNote);
            $order->log(OrderHistoryEntry::TYPE_DOCUMENT, 'history.credit_note_issued', $now, 'system', ['number' => $number, 'amount' => $amount->toDecimal()]);
            $order->record(new CreditNoteIssued($order->getId()->toRfc4122(), $order->getNumber(), $creditNote->getId()->toRfc4122()));
            $this->em->flush();

            return $creditNote;
        });
    }

    /**
     * @return list<CreditNote>
     */
    public function creditNotesOf(Order $order): array
    {
        return $this->em->getRepository(CreditNote::class)->findBy(['order' => $order], ['issuedAt' => 'ASC']);
    }

    public function readPdf(Invoice|CreditNote $document): string
    {
        return $this->storage->read($document->getPdfPath());
    }
}
