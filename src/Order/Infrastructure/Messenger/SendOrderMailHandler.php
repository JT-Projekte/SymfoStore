<?php

declare(strict_types=1);

namespace App\Order\Infrastructure\Messenger;

use App\Content\Application\LegalTextProvider;
use App\Content\Domain\LegalText;
use App\Content\Domain\LegalTextType;
use App\Order\Application\DigitalDelivery;
use App\Order\Application\EInvoice;
use App\Order\Application\InvoiceIssuer;
use App\Order\Application\Message\SendOrderMail;
use App\Order\Domain\CreditNote;
use App\Order\Domain\Invoice;
use App\Order\Domain\Order;
use App\Order\Domain\OrderHistoryEntry;
use App\Order\Domain\OrderReturn;
use App\Payment\Application\PaymentProcessor;
use App\Settings\Application\ShopSettingsProvider;
use App\Shared\Application\Mail\ShopMailer;
use App\Shared\Application\Pdf\PdfRendererInterface;
use App\Shipping\Domain\Shipment;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Uid\Uuid;

#[AsMessageHandler]
final readonly class SendOrderMailHandler
{
    public function __construct(
        private EntityManagerInterface $em,
        private ShopMailer $mailer,
        private InvoiceIssuer $invoices,
        private LegalTextProvider $legalTexts,
        private PdfRendererInterface $pdf,
        private PaymentProcessor $payments,
        private ShopSettingsProvider $settings,
        private UrlGeneratorInterface $urls,
        private ClockInterface $clock,
        private DigitalDelivery $digital,
        private EInvoice $einvoice,
        private LoggerInterface $logger,
    ) {
    }

    public function __invoke(SendOrderMail $message): void
    {
        $order = $this->em->find(Order::class, Uuid::fromString($message->orderId));
        if (!$order instanceof Order) {
            return;
        }
        $locale = $order->getLocale();
        $context = [
            'order' => $order,
            'orderUrl' => $this->urls->generate('order_confirmation', ['token' => $order->getAccessToken(), '_locale' => $locale], UrlGeneratorInterface::ABSOLUTE_URL),
            'payment' => $this->payments->latestPayment($order),
        ];
        $attachments = [];
        $mailType = $message->type;

        switch ($message->type) {
            case SendOrderMail::CONFIRMATION:
                foreach ([LegalTextType::Withdrawal, LegalTextType::WithdrawalForm, LegalTextType::Terms] as $type) {
                    $text = $this->legalTexts->current($type, $locale);
                    if (!$text instanceof LegalText) {
                        continue;
                    }
                    $attachments[] = [$this->legalPdf($text->getTitle(), $text->getContent(), $locale), $this->filename($text->getTitle()).'.pdf'];
                    $context['legal'][$type->value] = $text;
                }
                break;
            case SendOrderMail::PAYMENT_RECEIVED:
                $context['downloads'] = $this->digital->mailDownloads($order);
                $context['license_keys'] = $this->digital->licenseKeys($order);
                $context['link_days'] = $this->settings->get()->downloadLinkDays;
                $invoice = null === $message->documentId ? null : $this->em->find(Invoice::class, Uuid::fromString($message->documentId));
                if ($invoice instanceof Invoice) {
                    $attachments[] = [$this->invoicePdf($invoice), $invoice->getNumber().'.pdf'];
                    $context['invoice'] = $invoice;
                }
                break;
            case SendOrderMail::SHIPPED:
                $context['shipment'] = null === $message->documentId ? null : $this->em->find(Shipment::class, Uuid::fromString($message->documentId));
                break;
            case SendOrderMail::REFUNDED:
                $creditNote = null === $message->documentId ? null : $this->em->find(CreditNote::class, Uuid::fromString($message->documentId));
                if ($creditNote instanceof CreditNote) {
                    $attachments[] = [$this->invoices->readPdf($creditNote), $creditNote->getNumber().'.pdf'];
                    $context['creditNote'] = $creditNote;
                }
                break;
            case SendOrderMail::WITHDRAWAL:
                $return = null === $message->documentId ? null : $this->em->find(OrderReturn::class, Uuid::fromString($message->documentId));
                if (!$return instanceof OrderReturn) {
                    return;
                }
                $context['return'] = $return;
                if (OrderReturn::TYPE_RETURN === $return->getType()) {
                    $mailType = 'return_requested';
                }
                // The merchant is notified as well (receipt of the declaration must be handled promptly).
                $this->mailer->send($this->settings->get()->contactEmail, 'email.order.'.$mailType.'_merchant.subject', 'order/withdrawal_merchant', $context, $this->settings->get()->defaultLocale, ['number' => $order->getNumber()]);
                break;
        }

        $this->mailer->send(
            $order->getEmail(),
            'email.order.'.$mailType.'.subject',
            'order/'.$mailType,
            $context,
            $locale,
            ['number' => $order->getNumber()],
            $attachments,
            $order->getBillingAddress()->fullName(),
        );

        $order->log(OrderHistoryEntry::TYPE_MAIL, 'history.mail_sent', $this->clock->now(), 'system', ['type' => $mailType]);
        $this->em->flush();
    }

    /**
     * ZUGFeRD PDF when enabled – falls back to the plain PDF so the mail is never lost.
     */
    private function invoicePdf(Invoice $invoice): string
    {
        if ($this->settings->get()->einvoiceZugferd) {
            try {
                return $this->einvoice->zugferdPdf($invoice);
            } catch (\Throwable $e) {
                $this->logger->error('ZUGFeRD generation failed, sending the plain PDF.', ['invoice' => $invoice->getNumber(), 'exception' => $e]);
            }
        }

        return $this->invoices->readPdf($invoice);
    }

    private function legalPdf(string $title, string $content, string $locale): string
    {
        $settings = $this->settings->get();
        $content = strtr($content, [
            '{company}' => htmlspecialchars($settings->companyName),
            '{address}' => htmlspecialchars($settings->fullAddress()),
            '{email}' => htmlspecialchars($settings->contactEmail),
        ]);

        return $this->pdf->render('pdf/legal_text.html.twig', ['title' => $title, 'content' => $content, 'locale' => $locale, 'shop' => $settings]);
    }

    private function filename(string $title): string
    {
        return (string) preg_replace('/[^A-Za-z0-9-]+/', '-', iconv('UTF-8', 'ASCII//TRANSLIT', $title) ?: 'document');
    }
}
