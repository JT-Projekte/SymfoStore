<?php

declare(strict_types=1);

namespace App\Order\Application;

use App\Order\Domain\Invoice;
use horstoeko\zugferd\codelists\ZugferdAllowanceCodes;
use horstoeko\zugferd\codelists\ZugferdChargeCodes;
use horstoeko\zugferd\codelists\ZugferdVatCategoryCodes;
use horstoeko\zugferd\codelists\ZugferdVatTypeCodes;
use horstoeko\zugferd\ZugferdDocumentBuilder;
use horstoeko\zugferd\ZugferdDocumentPdfMerger;
use horstoeko\zugferd\ZugferdProfiles;

/**
 * Structured e-invoices (EN 16931) from the immutable invoice snapshot:
 * - XRechnung 3 (CII XML) – e.g. for public-sector buyers or as e-invoice attachment
 * - ZUGFeRD/Factur-X (PDF/A-3 with embedded EN 16931 XML) – the human-readable invoice
 *   with machine-readable data, accepted as e-invoice for B2B in Germany.
 *
 * Prices are gross in the shop. Line net amounts are derived per line; the remaining
 * difference to the authoritative tax basis per rate (shipping, discounts, rounding) is
 * stated as one document-level charge or allowance per rate, so totals reconcile exactly.
 */
final readonly class EInvoice
{
    public function __construct(private InvoiceIssuer $invoices)
    {
    }

    public function xrechnung(Invoice $invoice): string
    {
        return $this->build($invoice, ZugferdProfiles::PROFILE_XRECHNUNG_3)->getContent();
    }

    public function zugferdPdf(Invoice $invoice): string
    {
        $xml = $this->build($invoice, ZugferdProfiles::PROFILE_EN16931)->getContent();

        return (new ZugferdDocumentPdfMerger($xml, $this->invoices->readPdf($invoice)))->generateDocument()->downloadString();
    }

    private function build(Invoice $invoice, int $profile): ZugferdDocumentBuilder
    {
        /** @var array{number: string, issuedAt: string, deliveryDate: string, orderNumber: string, currency: string, smallBusiness: bool, paid: bool, total: int, paymentMethod: string, seller: array{name: string, street: string, postalCode: string, city: string, country: string, email: string, phone: ?string, vatId: ?string, taxNumber: ?string, registerNumber: ?string, bank: array{holder?: string, iban?: string, bic?: string}}, buyer: array{firstName: string, lastName: string, company?: ?string, street: string, addition?: ?string, postalCode: string, city: string, countryCode: string, email: string}, lines: list<array{sku: string, name: string, quantity: int, total: int, taxRate: int}>, taxes: list<array{rate: int, net: int, tax: int}>} $d */
        $d = $invoice->getDocument();
        $smallBusiness = $d['smallBusiness'];
        $category = $smallBusiness ? ZugferdVatCategoryCodes::EXEM_FROM_TAX : ZugferdVatCategoryCodes::STAN_RATE;
        $m = static fn (int $minor): float => round($minor / 100, 2);

        $doc = ZugferdDocumentBuilder::createNew($profile)
            ->setDocumentInformation($d['number'], '380', new \DateTimeImmutable($d['issuedAt']), $d['currency'])
            ->setDocumentBuyerReference($d['orderNumber'])
            ->setDocumentSupplyChainEvent(new \DateTimeImmutable($d['deliveryDate']))
            ->setDocumentBuyerOrderReferencedDocument($d['orderNumber']);
        if ($smallBusiness) {
            $doc->addDocumentNote('Kein Ausweis von Umsatzsteuer, da Kleinunternehmer gemäß § 19 UStG.');
        }

        $seller = $d['seller'];
        $doc->setDocumentSeller($seller['name'])
            ->setDocumentSellerAddress($seller['street'], null, null, $seller['postalCode'], $seller['city'], $seller['country'])
            ->setDocumentSellerContact($seller['name'], null, $seller['phone'] ?? '-', null, $seller['email'])
            ->setDocumentSellerCommunication('EM', $seller['email']);
        if (null !== ($seller['vatId'] ?? null) && '' !== $seller['vatId']) {
            $doc->addDocumentSellerTaxRegistration('VA', $seller['vatId']);
        }
        if (null !== ($seller['taxNumber'] ?? null) && '' !== $seller['taxNumber']) {
            $doc->addDocumentSellerTaxRegistration('FC', $seller['taxNumber']);
        }

        $buyer = $d['buyer'];
        $buyerName = trim(($buyer['company'] ?? '') ?: $buyer['firstName'].' '.$buyer['lastName']);
        $doc->setDocumentBuyer($buyerName)
            ->setDocumentBuyerAddress($buyer['street'], $buyer['addition'] ?? null, null, $buyer['postalCode'], $buyer['city'], $buyer['countryCode'])
            ->setDocumentBuyerCommunication('EM', $buyer['email']);

        if (isset($seller['bank']['iban'])) {
            $doc->addDocumentPaymentMeanToCreditTransfer($seller['bank']['iban'], $seller['bank']['holder'] ?? $seller['name'], null, $seller['bank']['bic'] ?? null, $d['number']);
        }
        $doc->addDocumentPaymentTerm($d['paid'] ? 'Bereits bezahlt ('.$d['paymentMethod'].')' : 'Zahlbar per '.$d['paymentMethod']);

        // Lines (net), grouped sums per rate.
        $lineNetPerRate = [];
        foreach ($d['lines'] as $i => $line) {
            $rate = $smallBusiness ? 0 : $line['taxRate'];
            $lineNet = (int) round($line['total'] * 10000 / (10000 + $rate));
            $lineNetPerRate[$rate] = ($lineNetPerRate[$rate] ?? 0) + $lineNet;
            $doc->addNewPosition((string) ($i + 1))
                ->setDocumentPositionProductDetails($line['name'], null, $line['sku'])
                ->setDocumentPositionNetPrice(round($lineNet / 100 / max(1, $line['quantity']), 4))
                ->setDocumentPositionQuantity((float) $line['quantity'], 'H87')
                ->addDocumentPositionTax($category, ZugferdVatTypeCodes::VALUE_ADDED_TAX, $rate / 100)
                ->setDocumentPositionLineSummation($m($lineNet));
        }

        // Tax breakdown (authoritative) and reconciliation per rate.
        $taxes = $smallBusiness ? [['rate' => 0, 'net' => $d['total'], 'tax' => 0]] : $d['taxes'];
        $charges = 0;
        $allowances = 0;
        $basisTotal = 0;
        $taxTotal = 0;
        foreach ($taxes as $row) {
            $diff = $row['net'] - ($lineNetPerRate[$row['rate']] ?? 0);
            if ($diff > 0) {
                $doc->addDocumentAllowanceCharge($m($diff), true, $category, ZugferdVatTypeCodes::VALUE_ADDED_TAX, $row['rate'] / 100, null, null, null, null, null, ZugferdChargeCodes::FREIGHT_SERVICE, 'Versandkosten');
                $charges += $diff;
            } elseif ($diff < 0) {
                $doc->addDocumentAllowanceCharge($m(-$diff), false, $category, ZugferdVatTypeCodes::VALUE_ADDED_TAX, $row['rate'] / 100, null, null, null, null, null, ZugferdAllowanceCodes::DISCOUNT, 'Rabatt');
                $allowances -= $diff;
            }
            if ($smallBusiness) {
                $doc->addDocumentTax($category, ZugferdVatTypeCodes::VALUE_ADDED_TAX, $m($row['net']), 0.0, 0.0, 'Kleinunternehmer gemäß § 19 UStG');
            } else {
                $doc->addDocumentTax($category, ZugferdVatTypeCodes::VALUE_ADDED_TAX, $m($row['net']), $m($row['tax']), $row['rate'] / 100);
            }
            $basisTotal += $row['net'];
            $taxTotal += $row['tax'];
        }

        $lineTotal = array_sum($lineNetPerRate);
        $grand = $basisTotal + $taxTotal;
        $doc->setDocumentSummation(
            $m($grand),
            $d['paid'] ? 0.0 : $m($grand),
            $m($lineTotal),
            $m($charges),
            $m($allowances),
            $m($basisTotal),
            $m($taxTotal),
            null,
            $d['paid'] ? $m($grand) : 0.0,
        );

        return $doc;
    }
}
