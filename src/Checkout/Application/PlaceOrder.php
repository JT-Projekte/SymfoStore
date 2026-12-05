<?php

declare(strict_types=1);

namespace App\Checkout\Application;

use App\Cart\Domain\Cart;
use App\Content\Application\LegalTextProvider;
use App\Customer\Domain\Customer;
use App\Inventory\Application\StockReservations;
use App\Inventory\Domain\InsufficientStock;
use App\Order\Application\NumberGenerator;
use App\Order\Domain\AddressSnapshot;
use App\Order\Domain\Event\OrderPlaced;
use App\Order\Domain\NumberSequence;
use App\Order\Domain\Order;
use App\Order\Domain\OrderHistoryEntry;
use App\Order\Domain\OrderItem;
use App\Payment\Application\PaymentProcessor;
use App\Payment\Domain\Payment;
use App\Payment\Domain\PaymentMethod;
use App\Pricing\Application\CouponService;
use App\Pricing\Domain\Coupon;
use App\Settings\Application\ShopSettingsProvider;
use App\Shipping\Application\ShippingCalculator;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Places an order from the cart. Everything is re-validated on the server: prices, taxes,
 * stock, coupon, shipping and payment method. Order, items (snapshots), stock reservation,
 * coupon redemption and payment are written in one transaction.
 */
final readonly class PlaceOrder
{
    public function __construct(
        private EntityManagerInterface $em,
        private CartTotalsCalculator $calculator,
        private NumberGenerator $numbers,
        private StockReservations $stock,
        private CouponService $coupons,
        private PaymentProcessor $payments,
        private LegalTextProvider $legalTexts,
        private ShopSettingsProvider $settings,
        private TranslatorInterface $translator,
        private ClockInterface $clock,
    ) {
    }

    /**
     * Stores the checkout draft on the cart (no validation of completeness).
     */
    public function saveDraft(Cart $cart, CheckoutData $data): void
    {
        if (!$cart->getCustomer() instanceof Customer) {
            $cart->setEmail($data->email);
        }
        $cart->setBillingAddress($data->billingAddress->toArray());
        $cart->setShippingAddress($data->differentShippingAddress ? $data->shippingAddress->toArray() : null);
        $cart->setShippingMethodCode($data->shippingMethod);
        $cart->setPaymentMethodCode($data->paymentMethod);
        $cart->setCustomerNote($data->customerNote);
    }

    /**
     * @return array{order: Order, payment: Payment}
     *
     * @throws CheckoutException
     */
    public function place(Cart $cart, CheckoutData $data): array
    {
        $this->saveDraft($cart, $data);
        $locale = $cart->getLocale();
        $settings = $this->settings->get();

        $totals = $this->calculator->calculate($cart, $data->deliveryAddress()->countryCode);
        $errors = $totals->errors;
        if ($totals->isEmpty()) {
            $errors[] = 'cart.empty';
        }
        if (null !== $totals->couponError) {
            $errors[] = $totals->couponError;
        }
        $shipping = null;
        foreach ($totals->shippingOptions as $option) {
            if ($option->code === $data->shippingMethod) {
                $shipping = $option;
            }
        }
        if (null === $shipping || $totals->shipping?->code !== $shipping->code) {
            $errors[] = 'checkout.error.shipping_method';
        }
        $paymentMethod = $this->payments->method((string) $data->paymentMethod);
        if (!$paymentMethod instanceof PaymentMethod) {
            $errors[] = 'checkout.error.payment_method';
        }
        $hasDigital = array_any($totals->lines, static fn (CartLine $l): bool => !$l->requiresShipping());
        if ($hasDigital && !$data->digitalConsent) {
            $errors[] = 'checkout.error.digital_consent';
        }
        $email = $cart->getCustomer()?->getEmail() ?? $data->email;
        if (null === $email || '' === $email) {
            $errors[] = 'checkout.error.email';
        }
        if ([] !== $errors || null === $shipping || !$paymentMethod instanceof PaymentMethod || null === $email) {
            throw new CheckoutException(array_values(array_unique($errors)));
        }

        try {
            return $this->em->wrapInTransaction(function () use ($cart, $data, $totals, $shipping, $paymentMethod, $email, $hasDigital, $locale, $settings): array {
                $now = $this->clock->now();
                $order = new Order(
                    $this->numbers->next(NumberSequence::ORDER),
                    $settings->currency,
                    $locale,
                    $email,
                    $cart->getCustomer(),
                    AddressSnapshot::fromArray($data->billingAddress->toArray()),
                    AddressSnapshot::fromArray($data->deliveryAddress()->toArray()),
                    $shipping->code,
                    ShippingCalculator::DIGITAL_DELIVERY === $shipping->code ? $this->translator->trans('shipping.digital_delivery', [], 'messages', $locale) : $shipping->name,
                    $paymentMethod->getCode(),
                    $this->translator->trans($paymentMethod->nameKey(), [], 'messages', $locale),
                    $this->legalTexts->checkoutReferences($locale),
                    $settings->smallBusiness,
                    $now,
                );
                $order->setCustomerNote($data->customerNote);
                if ($hasDigital) {
                    $order->recordDigitalContentConsent($now);
                }

                $quantities = [];
                $items = [];
                foreach ($totals->lines as $line) {
                    $variant = $line->variant;
                    $item = new OrderItem(
                        $order,
                        $variant->getProduct()->getId(),
                        $variant->getId(),
                        $variant->getSku(),
                        $line->name,
                        $line->variantLabel,
                        $variant->getProduct()->getType()->value,
                        $line->quantity,
                        $line->unitPrice,
                        $line->taxRate,
                        $variant->getWeightGrams(),
                    );
                    if ($variant->getProduct()->isWithdrawalExcluded()) {
                        $item->markWithdrawalExcluded();
                    }
                    $order->addItem($item);
                    $items[] = $item;
                    $quantities[$variant->getId()->toRfc4122()] = ($quantities[$variant->getId()->toRfc4122()] ?? 0) + $line->quantity;
                }
                $ratios = array_values(array_map(static fn (CartLine $l): int => max(1, $l->total->amount()), $totals->lines));
                if ($totals->discount->isPositive() && [] !== $ratios) {
                    $parts = $totals->discount->allocate($ratios);
                    foreach ($items as $i => $item) {
                        $item->allocateDiscount($parts[$i]);
                    }
                }
                $order->setTotals($totals->subtotal, $totals->discount, $totals->discount->isPositive() || $totals->freeShippingCoupon ? $totals->couponCode : null, $shipping->price, $totals->total, $totals->grossPerRate, $totals->taxes);

                $this->em->persist($order);
                $this->stock->reserve($order->getId(), $quantities);

                if (null !== $totals->couponCode && ($totals->discount->isPositive() || $totals->freeShippingCoupon)) {
                    $coupon = $this->coupons->find($totals->couponCode);
                    if ($coupon instanceof Coupon) {
                        $this->coupons->redeem($coupon, $order->getId(), $email);
                    }
                }

                $payment = $this->payments->createPayment($order, $paymentMethod);
                $order->log(OrderHistoryEntry::TYPE_STATE, 'history.placed', $now, $email, ['total' => $order->getTotal()->toDecimal()]);
                $order->record(new OrderPlaced($order->getId()->toRfc4122(), $order->getNumber()));

                $this->em->remove($cart);
                $this->em->flush();

                return ['order' => $order, 'payment' => $payment];
            });
        } catch (InsufficientStock) {
            throw new CheckoutException(['cart.error.insufficient_stock']);
        } catch (\DomainException $e) {
            throw new CheckoutException([$e->getMessage()]);
        }
    }

    public function totalsFor(Cart $cart, CheckoutData $data): CartTotals
    {
        return $this->calculator->calculate($cart, $data->deliveryAddress()->countryCode);
    }
}
