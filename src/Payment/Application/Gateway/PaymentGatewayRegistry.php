<?php

declare(strict_types=1);

namespace App\Payment\Application\Gateway;

use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Component\DependencyInjection\ServiceLocator;

final readonly class PaymentGatewayRegistry
{
    /**
     * @param ServiceLocator<PaymentGatewayInterface> $gateways
     */
    public function __construct(
        #[AutowireLocator('symfostore.payment_gateway', defaultIndexMethod: 'code')]
        private ServiceLocator $gateways,
    ) {
    }

    public function has(string $code): bool
    {
        return $this->gateways->has($code);
    }

    public function get(string $code): PaymentGatewayInterface
    {
        if (!$this->gateways->has($code)) {
            throw new \InvalidArgumentException(\sprintf('Unknown payment gateway "%s".', $code));
        }

        return $this->gateways->get($code);
    }

    public function isAvailable(string $code): bool
    {
        return $this->has($code) && $this->get($code)->isAvailable();
    }
}
