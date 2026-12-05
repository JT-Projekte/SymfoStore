<?php

declare(strict_types=1);

namespace App\Order\Application;

use App\Order\Domain\Order;
use App\Settings\Application\ShopSettingsProvider;
use App\Shared\Domain\Money;

/**
 * Builds the immutable data snapshot of invoices and credit notes (§ 14 UStG mandatory fields):
 * seller with tax number / VAT ID, buyer, date, sequential number, delivery date, items with
 * quantity, net amounts and tax per rate, gross total, small-business note.
 */
final readonly class DocumentBuilder
{
    public function __construct(private ShopSettingsProvider $settings)
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function invoice(Order $order, string $number, \DateTimeImmutable $issuedAt): array
    {
        $lines = [];
        foreach ($order->getItems() as $item) {
            $lines[] = [
                'sku' => $item->getSku(),
                'name' => $item->getName(),
                'quantity' => $item->getQuantity(),
                'unitPrice' => $item->getUnitPrice()->amount(),
                'total' => $item->getTotal()->amount(),
                'taxRate' => $item->getTaxRate(),
            ];
        }

        return $this->base($order, $number, $issuedAt) + [
            'lines' => $lines,
            'subtotal' => $order->getSubtotal()->amount(),
            'discount' => $order->getDiscountTotal()->amount(),
            'couponCode' => $order->getCouponCode(),
            'shipping' => $order->getShippingTotal()->amount(),
            'shippingMethod' => $order->getShippingMethodName(),
            'total' => $order->getTotal()->amount(),
            'net' => $order->getNetTotal()->amount(),
            'taxes' => $this->taxRows($order),
            'paymentMethod' => $order->getPaymentMethodName(),
            'paid' => $order->isPaid(),
        ];
    }

    /**
     * Credit note for a (partial) refund: the amount is split across the tax rates in the
     * same proportion as the original order.
     *
     * @return array<string, mixed>
     */
    public function creditNote(Order $order, string $number, \DateTimeImmutable $issuedAt, Money $amount, string $reason, ?string $invoiceNumber): array
    {
        $grossPerRate = [];
        foreach ($order->getTaxBreakdown() as $rate => $row) {
            $grossPerRate[$rate] = $row['gross']->amount();
        }
        $taxes = [];
        $taxTotal = Money::zero($amount->currency());
        if ([] !== $grossPerRate && !$order->isSmallBusiness()) {
            $rates = array_keys($grossPerRate);
            $parts = $amount->allocate(array_map(static fn (int $g): int => max(1, $g), array_values($grossPerRate)));
            foreach ($rates as $i => $rate) {
                if ($rate <= 0) {
                    continue;
                }
                $tax = $parts[$i]->taxFromGross($rate);
                $taxes[] = ['rate' => $rate, 'net' => $parts[$i]->minus($tax)->amount(), 'tax' => $tax->amount()];
                $taxTotal = $taxTotal->plus($tax);
            }
        }

        return $this->base($order, $number, $issuedAt) + [
            'reason' => $reason,
            'invoiceNumber' => $invoiceNumber,
            'total' => $amount->amount(),
            'net' => $amount->minus($taxTotal)->amount(),
            'taxTotal' => $taxTotal->amount(),
            'taxes' => $taxes,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function base(Order $order, string $number, \DateTimeImmutable $issuedAt): array
    {
        $s = $this->settings->get();

        return [
            'number' => $number,
            'issuedAt' => $issuedAt->format(\DATE_ATOM),
            'deliveryDate' => ($order->getPaidAt() ?? $issuedAt)->format('Y-m-d'),
            'orderNumber' => $order->getNumber(),
            'orderDate' => $order->getPlacedAt()->format('Y-m-d'),
            'currency' => $order->getCurrency(),
            'locale' => $order->getLocale(),
            'smallBusiness' => $order->isSmallBusiness(),
            'seller' => [
                'name' => $s->companyName,
                'street' => $s->street,
                'postalCode' => $s->postalCode,
                'city' => $s->city,
                'country' => $s->countryCode,
                'email' => $s->contactEmail,
                'phone' => $s->phone,
                'vatId' => $s->vatId,
                'taxNumber' => $s->taxNumber,
                'managingDirector' => $s->managingDirector,
                'registerCourt' => $s->registerCourt,
                'registerNumber' => $s->registerNumber,
                'bank' => array_filter(['holder' => $s->bankAccountHolder, 'iban' => $s->iban, 'bic' => $s->bic, 'name' => $s->bankName]),
            ],
            'buyer' => $order->getBillingAddress()->toArray() + ['email' => $order->getEmail()],
        ];
    }

    /**
     * @return list<array{rate: int, net: int, tax: int}>
     */
    private function taxRows(Order $order): array
    {
        $rows = [];
        foreach ($order->getTaxBreakdown() as $rate => $row) {
            $rows[] = ['rate' => $rate, 'net' => $row['net']->amount(), 'tax' => $row['tax']->amount()];
        }

        return $rows;
    }
}
