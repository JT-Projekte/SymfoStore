<?php

declare(strict_types=1);

namespace App\Order\UI\Admin;

use App\Order\Application\InvoiceIssuer;
use App\Order\Application\OrderWorkflow;
use App\Order\Domain\Order;
use App\Payment\Application\PaymentProcessor;
use App\Shipping\Application\ShipmentRecorder;
use App\Shipping\Domain\Carrier;
use App\Shipping\Infrastructure\Dhl\DhlParcelClient;
use Twig\Attribute\AsTwigFunction;

final readonly class OrderAdminExtension
{
    public function __construct(
        private OrderWorkflow $workflow,
        private PaymentProcessor $payments,
        private InvoiceIssuer $invoices,
        private ShipmentRecorder $shipments,
        private DhlParcelClient $dhl,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    #[AsTwigFunction('order_admin_data')]
    public function data(Order $order): array
    {
        return [
            'payment' => $this->payments->latestPayment($order),
            'invoice' => $this->invoices->invoiceOf($order),
            'credit_notes' => $this->invoices->creditNotesOf($order),
            'shipments' => $this->shipments->shipmentsOf($order),
            'transitions' => $this->workflow->enabledTransitions($order),
            'can_ship' => $this->workflow->canShip($order),
            'dhl_configured' => $this->dhl->isConfigured(),
            'carriers' => Carrier::cases(),
        ];
    }
}
