<?php

declare(strict_types=1);

namespace App\Payment\UI\Storefront;

use App\Payment\Application\PaymentProcessor;
use App\Payment\Domain\PaymentMethod;
use Twig\Attribute\AsTwigFunction;

final readonly class PaymentMethodsExtension
{
    public function __construct(private PaymentProcessor $payments)
    {
    }

    /**
     * @return list<PaymentMethod>
     */
    #[AsTwigFunction('payment_methods')]
    public function methods(): array
    {
        return $this->payments->availableMethods();
    }
}
