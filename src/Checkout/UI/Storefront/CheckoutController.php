<?php

declare(strict_types=1);

namespace App\Checkout\UI\Storefront;

use App\Cart\Application\CartProvider;
use App\Cart\Domain\Cart;
use App\Checkout\Application\AddressData;
use App\Checkout\Application\CartLine;
use App\Checkout\Application\CartTotals;
use App\Checkout\Application\CheckoutData;
use App\Checkout\Application\CheckoutException;
use App\Checkout\Application\PlaceOrder;
use App\Checkout\UI\Storefront\Form\CheckoutType;
use App\Customer\Domain\Customer;
use App\Payment\Application\Gateway\PaymentUrls;
use App\Payment\Application\PaymentProcessor;
use App\Shipping\Application\ShippingCalculator;
use App\Shipping\Application\ShippingOption;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\ClickableInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * One-page checkout: address → shipping → payment → review & „Zahlungspflichtig bestellen“.
 */
final class CheckoutController extends AbstractController
{
    public function __construct(
        private readonly CartProvider $carts,
        private readonly PlaceOrder $placeOrder,
        private readonly PaymentProcessor $payments,
        private readonly ShippingCalculator $shipping,
        private readonly EntityManagerInterface $em,
        private readonly TranslatorInterface $translator,
        private readonly LoggerInterface $logger,
    ) {
    }

    #[Route(path: ['de' => '/kasse', 'en' => '/en/checkout'], name: 'checkout', methods: ['GET', 'POST'])]
    public function __invoke(Request $request): Response
    {
        $cart = $this->carts->current();
        if (!$cart instanceof Cart || $cart->isEmpty()) {
            return $this->redirectToRoute('cart_show');
        }
        $cart->setLocale($request->getLocale());

        $data = $this->draftFrom($cart);
        $customer = $this->getUser();
        $totals = $this->placeOrder->totalsFor($cart, $data);
        $form = $this->buildForm($request, $data, $totals, $customer instanceof Customer);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            $update = $form->get('update');
            if ($update instanceof ClickableInterface && $update->isClicked()) {
                $this->placeOrder->saveDraft($cart, $data);
                $this->em->flush();

                return $this->redirectToRoute('checkout', status: Response::HTTP_SEE_OTHER);
            }

            if ($form->isValid()) {
                try {
                    ['order' => $order, 'payment' => $payment] = $this->placeOrder->place($cart, $data);
                } catch (CheckoutException $e) {
                    foreach ($e->errors as $error) {
                        $this->addFlash('error', $this->translator->trans($error));
                    }
                    if ($this->em->isOpen()) {
                        $this->placeOrder->saveDraft($cart, $data);
                        $this->em->flush();
                    }

                    return $this->redirectToRoute('checkout', status: Response::HTTP_SEE_OTHER);
                }
                $this->carts->forget();

                $confirmationUrl = $this->generateUrl('order_confirmation', ['token' => $order->getAccessToken()], UrlGeneratorInterface::ABSOLUTE_URL);
                try {
                    $redirect = $this->payments->start($payment, new PaymentUrls(
                        $this->generateUrl('payment_return', ['token' => $order->getAccessToken()], UrlGeneratorInterface::ABSOLUTE_URL),
                        $this->generateUrl('payment_cancel', ['token' => $order->getAccessToken()], UrlGeneratorInterface::ABSOLUTE_URL),
                        $this->generateUrl('payment_webhook', ['gateway' => $payment->getGateway()], UrlGeneratorInterface::ABSOLUTE_URL),
                    ));
                } catch (\Throwable $e) {
                    $this->logger->error('Starting the payment failed.', ['order' => $order->getNumber(), 'exception' => $e]);
                    $this->addFlash('error', 'checkout.error.payment_start');

                    return $this->redirect($confirmationUrl);
                }

                return $this->redirect($redirect ?? $confirmationUrl);
            }
        }

        $response = $this->render('storefront/checkout/checkout.html.twig', [
            'form' => $form,
            'totals' => $totals,
            'cart' => $cart,
        ], new Response(null, $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
        $response->headers->set('X-Robots-Tag', 'noindex');

        return $response->setPrivate();
    }

    /**
     * @return FormInterface<CheckoutData>
     */
    private function buildForm(Request $request, CheckoutData $data, CartTotals $totals, bool $loggedIn): FormInterface
    {
        $locale = $request->getLocale();
        $shippingChoices = [];
        foreach ($totals->shippingOptions as $option) {
            $shippingChoices[$this->shippingLabel($option, $locale)] = $option->code;
        }
        $paymentChoices = [];
        foreach ($this->payments->availableMethods() as $method) {
            $paymentChoices[$this->translator->trans($method->nameKey())] = $method->getCode();
        }
        if (null === $data->shippingMethod || !\in_array($data->shippingMethod, $shippingChoices, true)) {
            $data->shippingMethod = $totals->shipping?->code;
        }
        if (null === $data->paymentMethod || !\in_array($data->paymentMethod, $paymentChoices, true)) {
            $data->paymentMethod = array_values($paymentChoices)[0] ?? null;
        }

        $countries = $this->shipping->destinationCountries();

        return $this->createForm(CheckoutType::class, $data, [
            'countries' => [] === $countries ? ['DE'] : $countries,
            'locale' => $locale,
            'logged_in' => $loggedIn,
            'shipping_choices' => $shippingChoices,
            'payment_choices' => $paymentChoices,
            'requires_digital_consent' => array_any($totals->lines, static fn (CartLine $l): bool => !$l->requiresShipping()),
        ]);
    }

    private function shippingLabel(ShippingOption $option, string $locale): string
    {
        $name = ShippingCalculator::DIGITAL_DELIVERY === $option->code ? $this->translator->trans('shipping.digital_delivery') : $option->name;
        $price = $option->free ? $this->translator->trans('shipping.free') : $option->price->format('en' === $locale ? 'en_IE' : 'de_DE');

        return trim($name.' – '.$price.(null !== $option->description ? ' ('.$option->description.')' : ''));
    }

    private function draftFrom(Cart $cart): CheckoutData
    {
        $data = new CheckoutData();
        $data->email = $cart->getEmail();
        $customer = $cart->getCustomer();
        if (null !== $cart->getBillingAddress()) {
            $data->billingAddress = AddressData::fromArray($cart->getBillingAddress());
        } elseif ($customer instanceof Customer) {
            $address = $customer->getDefaultBillingAddress();
            $data->billingAddress = AddressData::fromArray($address?->toSnapshot() ?? ['firstName' => $customer->getFirstName(), 'lastName' => $customer->getLastName()]);
        }
        if (null !== $cart->getShippingAddress()) {
            $data->differentShippingAddress = true;
            $data->shippingAddress = AddressData::fromArray($cart->getShippingAddress());
        }
        $data->shippingMethod = $cart->getShippingMethodCode();
        $data->paymentMethod = $cart->getPaymentMethodCode();
        $data->customerNote = $cart->getCustomerNote();

        return $data;
    }
}
