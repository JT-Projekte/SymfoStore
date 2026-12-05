<?php

declare(strict_types=1);

namespace App\Checkout\Application;

use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Input of the one-page checkout (validated DTO).
 */
final class CheckoutData
{
    #[Assert\NotBlank(groups: ['place'])]
    #[Assert\Email]
    #[Assert\Length(max: 180)]
    public ?string $email = null;

    #[Assert\Valid]
    public AddressData $billingAddress;

    public bool $differentShippingAddress = false;

    /** Validated only when a different shipping address is used (see validateShippingAddress). */
    public AddressData $shippingAddress;

    #[Assert\NotBlank(groups: ['place'])]
    public ?string $shippingMethod = null;

    #[Assert\NotBlank(groups: ['place'])]
    public ?string $paymentMethod = null;

    #[Assert\Length(max: 2000)]
    public ?string $customerNote = null;

    #[Assert\IsTrue(message: 'checkout.error.accept_terms', groups: ['place'])]
    public bool $acceptTerms = false;

    /** Required when the cart contains digital products (§ 356 (5) BGB). */
    public bool $digitalConsent = false;

    public function __construct()
    {
        $this->billingAddress = new AddressData();
        $this->shippingAddress = new AddressData();
    }

    #[Assert\Callback(groups: ['place'])]
    public function validateShippingAddress(ExecutionContextInterface $context): void
    {
        if ($this->differentShippingAddress) {
            $context->getValidator()->inContext($context)->atPath('shippingAddress')->validate($this->shippingAddress, null, ['Default', 'place']);
        }
    }

    public function deliveryAddress(): AddressData
    {
        return $this->differentShippingAddress ? $this->shippingAddress : $this->billingAddress;
    }
}
