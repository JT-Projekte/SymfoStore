<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Order\Application\EInvoice;
use App\Order\Application\InvoiceIssuer;
use App\Order\Domain\Invoice;
use App\Payment\Application\PaymentProcessor;
use App\Pricing\Domain\Coupon;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class EInvoiceTest extends WebTestCase
{
    use CheckoutHelperTrait;

    public function testXRechnungTotalsReconcileWithMixedRatesShippingAndDiscount(): void
    {
        $invoice = $this->paidInvoice(withCoupon: true);
        $xml = self::getContainer()->get(EInvoice::class)->xrechnung($invoice);

        $dom = new \DOMDocument();
        self::assertTrue($dom->loadXML($xml));
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('ram', 'urn:un:unece:uncefact:data:standard:ReusableAggregateBusinessInformationEntity:100');
        $xpath->registerNamespace('rsm', 'urn:un:unece:uncefact:data:standard:CrossIndustryInvoice:100');
        $value = static fn (string $q): float => (float) $xpath->evaluate('string('.$q.')');

        self::assertStringContainsString('xrechnung_3', (string) $xpath->evaluate('string(//rsm:ExchangedDocumentContext/ram:GuidelineSpecifiedDocumentContextParameter/ram:ID)'));
        self::assertSame($invoice->getNumber(), (string) $xpath->evaluate('string(//rsm:ExchangedDocument/ram:ID)'));

        $sum = '//ram:SpecifiedTradeSettlementHeaderMonetarySummation/';
        $lineTotal = $value($sum.'ram:LineTotalAmount');
        $charges = $value($sum.'ram:ChargeTotalAmount');
        $allowances = $value($sum.'ram:AllowanceTotalAmount');
        $basis = $value($sum.'ram:TaxBasisTotalAmount');
        $tax = $value($sum.'ram:TaxTotalAmount');
        $grand = $value($sum.'ram:GrandTotalAmount');

        // EN 16931 BR-CO-13/15: basis = lines + charges − allowances; grand total = basis + tax.
        self::assertEqualsWithDelta($lineTotal + $charges - $allowances, $basis, 0.001);
        self::assertEqualsWithDelta($basis + $tax, $grand, 0.001);
        self::assertSame($invoice->getTotal()->amount(), (int) round($grand * 100));
        self::assertSame($invoice->getTaxTotal()->amount(), (int) round($tax * 100));
        self::assertSame(0.0, $value($sum.'ram:DuePayableAmount'), 'paid invoice');

        // Line sums per position add up to LineTotalAmount.
        $positions = 0.0;
        foreach ($xpath->query('//ram:SpecifiedLineTradeSettlement/ram:SpecifiedTradeSettlementLineMonetarySummation/ram:LineTotalAmount') ?: [] as $node) {
            $positions += (float) $node->nodeValue;
        }
        self::assertEqualsWithDelta($lineTotal, $positions, 0.001);
        self::assertGreaterThanOrEqual(2, (int) $xpath->evaluate('count(//ram:ApplicableTradeTax[ram:RateApplicablePercent])'), 'tax breakdown for 19 % and 7 %');
    }

    public function testZugferdPdfEmbedsTheXml(): void
    {
        $invoice = $this->paidInvoice(withCoupon: false);
        $pdf = self::getContainer()->get(EInvoice::class)->zugferdPdf($invoice);

        self::assertStringStartsWith('%PDF-', $pdf);
        self::assertStringContainsString('factur-x.xml', $pdf);
        self::assertStringContainsString('pdfaid:part', $pdf, 'PDF/A-3 metadata');
    }

    private function paidInvoice(bool $withCoupon): Invoice
    {
        $client = self::createClient();
        $client->disableReboot();
        $this->addToCart($client, 'MUG-CLASSIC', 2);   // 19 %
        $this->addToCart($client, 'COF-ESPRESSO-250G'); // 7 %
        if ($withCoupon) {
            $coupon = $this->em()->getRepository(Coupon::class)->findOneBy(['code' => 'WILLKOMMEN10']);
            self::assertInstanceOf(Coupon::class, $coupon);
            $client->request('POST', '/warenkorb/gutschein', ['code' => $coupon->getCode(), '_token' => 'csrf-token'], server: ['HTTP_ORIGIN' => 'http://localhost']);
        }
        $this->checkout($client);
        $this->consumeAsync();
        $order = $this->lastOrder();
        $payments = self::getContainer()->get(PaymentProcessor::class);
        $payment = $payments->latestPayment($order);
        self::assertNotNull($payment);
        $payments->capture($payment, null, 'admin');
        $this->em()->flush();
        $this->consumeAsync();

        $invoice = self::getContainer()->get(InvoiceIssuer::class)->invoiceOf($this->lastOrder());
        self::assertInstanceOf(Invoice::class, $invoice);

        return $invoice;
    }
}
