<?php

declare(strict_types=1);

namespace App\Integration\Application;

use App\Order\Domain\Order;
use App\Order\Domain\OrderItem;

/**
 * Stable JSON representation of an order for the API and webhooks (amounts in minor units).
 */
final class OrderRepresentation
{
    /**
     * @return array<string, mixed>
     */
    public static function of(Order $order): array
    {
        return [
            'number' => $order->getNumber(),
            'state' => $order->getState(),
            'paymentState' => $order->getPaymentState(),
            'shippingState' => $order->getShippingState(),
            'placedAt' => $order->getPlacedAt()->format(\DATE_ATOM),
            'email' => $order->getEmail(),
            'locale' => $order->getLocale(),
            'currency' => $order->getCurrency(),
            'subtotal' => $order->getSubtotal()->amount(),
            'discount' => $order->getDiscountTotal()->amount(),
            'shipping' => $order->getShippingTotal()->amount(),
            'total' => $order->getTotal()->amount(),
            'taxTotal' => $order->getTaxTotal()->amount(),
            'shippingMethod' => $order->getShippingMethodCode(),
            'paymentMethod' => $order->getPaymentMethodName(),
            'billingAddress' => $order->getBillingAddress()->toArray(),
            'shippingAddress' => $order->requiresShipping() ? $order->getShippingAddress()->toArray() : null,
            'items' => array_values(array_map(static fn (OrderItem $i): array => [
                'sku' => $i->getSku(),
                'name' => $i->getName(),
                'variant' => $i->getVariantLabel(),
                'quantity' => $i->getQuantity(),
                'shippedQuantity' => $i->getShippedQuantity(),
                'unitPrice' => $i->getUnitPrice()->amount(),
                'total' => $i->getTotal()->amount(),
                'discount' => $i->getDiscount()->amount(),
                'taxRate' => $i->getTaxRate(),
            ], $order->getItems()->toArray())),
        ];
    }
}
