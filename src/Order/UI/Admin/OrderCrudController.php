<?php

declare(strict_types=1);

namespace App\Order\UI\Admin;

use App\Admin\Domain\AdminUser;
use App\Order\Application\EInvoice;
use App\Order\Application\InvoiceIssuer;
use App\Order\Application\OrderWorkflow;
use App\Order\Domain\CreditNote;
use App\Order\Domain\Invoice;
use App\Order\Domain\Order;
use App\Order\Domain\OrderState;
use App\Order\Domain\PaymentState;
use App\Order\Domain\ShippingState;
use App\Payment\Application\PaymentProcessor;
use App\Shared\Domain\Money;
use App\Shipping\Application\ShipmentRecorder;
use App\Shipping\Domain\Carrier;
use App\Shipping\Domain\Shipment;
use App\Shipping\Infrastructure\Dhl\DhlParcelClient;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\Field;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\DateTimeFilter;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use League\Flysystem\FilesystemOperator;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Workflow\Exception\LogicException;

/**
 * Orders are never edited directly: every change goes through workflow actions.
 *
 * @extends AbstractCrudController<Order>
 */
#[IsGranted('ROLE_BACKOFFICE')]
final class OrderCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly OrderWorkflow $workflow,
        private readonly PaymentProcessor $payments,
        private readonly InvoiceIssuer $invoices,
        private readonly AdminUrlGenerator $urls,
        private readonly ShipmentRecorder $shipmentRecorder,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Order::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.entity.order')
            ->setEntityLabelInPlural('admin.entity.orders')
            ->setSearchFields(['number', 'email', 'billingAddress'])
            ->setDefaultSort(['placedAt' => 'DESC'])
            ->overrideTemplate('crud/detail', 'admin/order/detail.html.twig');
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->disable(Action::NEW, Action::EDIT, Action::DELETE, Action::BATCH_DELETE)
            ->add(Crud::PAGE_INDEX, Action::DETAIL);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(ChoiceFilter::new('state', 'admin.field.order_state')->setChoices($this->choices(OrderState::cases())))
            ->add(ChoiceFilter::new('paymentState', 'admin.field.payment_state')->setChoices($this->choices(PaymentState::cases())))
            ->add(ChoiceFilter::new('shippingState', 'admin.field.shipping_state')->setChoices($this->choices(ShippingState::cases())))
            ->add(ChoiceFilter::new('paymentMethodCode', 'admin.field.payment_method')->setChoices(['Stripe' => 'stripe', 'PayPal' => 'paypal', 'Vorkasse / Prepayment' => 'prepayment', 'Test' => 'test']))
            ->add(DateTimeFilter::new('placedAt', 'admin.field.placed_at'));
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('number', 'admin.field.order_number');
        yield DateTimeField::new('placedAt', 'admin.field.placed_at');
        yield Field::new('customerName', 'admin.field.customer')
            ->formatValue(static fn ($v, Order $o): string => $o->getBillingAddress()->fullName());
        yield EmailField::new('email', 'admin.field.email');
        yield ChoiceField::new('state', 'admin.field.order_state')->setChoices($this->choices(OrderState::cases()))->renderAsBadges([
            'new' => 'secondary', 'paid' => 'info', 'processing' => 'primary', 'shipped' => 'primary', 'completed' => 'success', 'cancelled' => 'danger', 'returned' => 'warning',
        ]);
        yield ChoiceField::new('paymentState', 'admin.field.payment_state')->setChoices($this->choices(PaymentState::cases()))->renderAsBadges([
            'open' => 'warning', 'authorized' => 'info', 'paid' => 'success', 'partially_refunded' => 'info', 'refunded' => 'secondary', 'failed' => 'danger',
        ]);
        yield ChoiceField::new('shippingState', 'admin.field.shipping_state')->setChoices($this->choices(ShippingState::cases()));
        yield Field::new('total', 'admin.field.total')->formatValue(static fn ($v, Order $o): string => $o->getTotal()->format('de_DE'));
    }

    // --- actions (POST from the detail page) ---

    /**
     * @param AdminContext<Order> $context
     */
    #[AdminRoute(path: '/{entityId}/confirm-payment', name: 'confirm_payment', options: ['methods' => ['POST']])]
    #[IsGranted('ROLE_SUPPORT')]
    public function confirmPayment(AdminContext $context, Request $request): RedirectResponse
    {
        return $this->act($context, $request, function (Order $order): void {
            $payment = $this->payments->latestPayment($order) ?? throw new \DomainException('order.error.no_payment');
            if (!$this->payments->capture($payment, null, $this->author())) {
                throw new \DomainException('order.error.payment_not_open');
            }
        }, 'admin.flash.payment_confirmed');
    }

    /**
     * @param AdminContext<Order> $context
     */
    #[AdminRoute(path: '/{entityId}/ship', name: 'ship', options: ['methods' => ['POST']])]
    #[IsGranted('ROLE_WAREHOUSE')]
    public function ship(AdminContext $context, Request $request): RedirectResponse
    {
        return $this->act($context, $request, function (Order $order) use ($request): void {
            $quantities = [];
            foreach ($request->request->all('quantities') as $itemId => $quantity) {
                if (\is_string($itemId) && is_numeric($quantity) && (int) $quantity > 0) {
                    $quantities[$itemId] = (int) $quantity;
                }
            }
            if ([] === $quantities) {
                throw new \DomainException('order.error.nothing_to_ship');
            }
            $carrier = Carrier::tryFrom($request->request->getString('carrier'));
            $tracking = trim(mb_substr($request->request->getString('tracking'), 0, 100));
            $this->workflow->ship($order, $quantities, $carrier, '' === $tracking ? null : $tracking, $this->author());
        }, 'admin.flash.shipped');
    }

    /**
     * Creates a DHL label for all open items, records the shipment (tracking mail) and keeps
     * the label PDF in the private storage.
     *
     * @param AdminContext<Order> $context
     */
    #[AdminRoute(path: '/{entityId}/dhl-label', name: 'dhl_label', options: ['methods' => ['POST']])]
    #[IsGranted('ROLE_WAREHOUSE')]
    public function dhlLabel(AdminContext $context, Request $request, DhlParcelClient $dhl, #[Target('private.storage')] FilesystemOperator $storage): RedirectResponse
    {
        return $this->act($context, $request, function (Order $order) use ($dhl, $storage): void {
            if (!$dhl->isConfigured()) {
                throw new \DomainException('admin.order.dhl_not_configured');
            }
            $quantities = [];
            $weight = 0;
            foreach ($order->getItems() as $item) {
                if (!$item->isDigital() && $item->getOpenQuantity() > 0) {
                    $quantities[$item->getId()->toRfc4122()] = $item->getOpenQuantity();
                    $weight += ($item->getWeightGrams() ?? 0) * $item->getOpenQuantity();
                }
            }
            if ([] === $quantities) {
                throw new \DomainException('order.error.nothing_to_ship');
            }
            $result = $dhl->createShipment($order->getNumber(), $order->getShippingAddress(), $order->getEmail(), 0 === $weight ? 1000 : $weight + 200);
            $storage->write('labels/'.$result['trackingNumber'].'.pdf', $result['label']);
            $this->workflow->ship($order, $quantities, Carrier::Dhl, $result['trackingNumber'], $this->author());
        }, 'admin.flash.dhl_label_created');
    }

    /**
     * @param AdminContext<Order> $context
     */
    #[AdminRoute(path: '/{entityId}/label/{tracking}', name: 'dhl_label_download', options: ['requirements' => ['tracking' => '[0-9A-Za-z]{8,40}']])]
    #[IsGranted('ROLE_WAREHOUSE')]
    public function dhlLabelDownload(AdminContext $context, string $tracking, #[Target('private.storage')] FilesystemOperator $storage): Response
    {
        $order = $context->getEntity()->getInstance();
        \assert($order instanceof Order);
        $path = 'labels/'.$tracking.'.pdf';
        $own = array_filter($this->shipmentRecorder->shipmentsOf($order), static fn (Shipment $s): bool => $s->getTrackingNumber() === $tracking);
        if ([] === $own || !$storage->fileExists($path)) {
            throw $this->createNotFoundException();
        }

        return new Response($storage->read($path), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_INLINE, 'DHL-'.$tracking.'.pdf'),
        ]);
    }

    /**
     * @param AdminContext<Order> $context
     */
    #[AdminRoute(path: '/{entityId}/complete', name: 'complete', options: ['methods' => ['POST']])]
    #[IsGranted('ROLE_WAREHOUSE')]
    public function complete(AdminContext $context, Request $request): RedirectResponse
    {
        return $this->act($context, $request, fn (Order $order) => $this->workflow->complete($order, $this->author()), 'admin.flash.completed');
    }

    /**
     * @param AdminContext<Order> $context
     */
    #[AdminRoute(path: '/{entityId}/cancel', name: 'cancel', options: ['methods' => ['POST']])]
    #[IsGranted('ROLE_SUPPORT')]
    public function cancel(AdminContext $context, Request $request): RedirectResponse
    {
        return $this->act($context, $request, function (Order $order) use ($request): void {
            $reason = trim(mb_substr($request->request->getString('reason'), 0, 255)) ?: 'admin';
            $wasPaid = $order->isPaid();
            $this->workflow->cancel($order, $reason, $this->author());
            $this->em->flush();
            if ($wasPaid && $order->getRefundableAmount()->isPositive()) {
                $this->payments->refund($order, $order->getRefundableAmount(), $reason, $this->author());
            }
        }, 'admin.flash.cancelled');
    }

    /**
     * @param AdminContext<Order> $context
     */
    #[AdminRoute(path: '/{entityId}/refund', name: 'refund', options: ['methods' => ['POST']])]
    #[IsGranted('ROLE_SUPPORT')]
    public function refund(AdminContext $context, Request $request): RedirectResponse
    {
        return $this->act($context, $request, function (Order $order) use ($request): void {
            $raw = str_replace(',', '.', trim($request->request->getString('amount')));
            if (1 !== preg_match('/^\d{1,7}(\.\d{1,2})?$/', $raw) || !is_numeric($raw)) {
                throw new \DomainException('order.error.refund_amount');
            }
            $reason = trim(mb_substr($request->request->getString('reason'), 0, 255)) ?: 'refund';
            $this->payments->refund($order, Money::of($raw, $order->getCurrency()), $reason, $this->author());
        }, 'admin.flash.refunded');
    }

    /**
     * @param AdminContext<Order> $context
     */
    #[AdminRoute(path: '/{entityId}/return', name: 'mark_returned', options: ['methods' => ['POST']])]
    #[IsGranted('ROLE_WAREHOUSE')]
    public function markReturned(AdminContext $context, Request $request): RedirectResponse
    {
        return $this->act($context, $request, fn (Order $order) => $this->workflow->markReturned($order, $this->author()), 'admin.flash.returned');
    }

    /**
     * @param AdminContext<Order> $context
     */
    #[AdminRoute(path: '/{entityId}/note', name: 'note', options: ['methods' => ['POST']])]
    public function note(AdminContext $context, Request $request): RedirectResponse
    {
        return $this->act($context, $request, function (Order $order) use ($request): void {
            $note = trim($request->request->getString('note'));
            if ('' === $note) {
                throw new \DomainException('order.error.empty_note');
            }
            $this->workflow->addNote($order, $note, $this->author());
        }, 'admin.flash.note_added');
    }

    /**
     * @param AdminContext<Order> $context
     */
    #[AdminRoute(path: '/{entityId}/invoice', name: 'issue_invoice', options: ['methods' => ['POST']])]
    #[IsGranted('ROLE_SUPPORT')]
    public function issueInvoice(AdminContext $context, Request $request): RedirectResponse
    {
        return $this->act($context, $request, function (Order $order): void {
            if (!$order->isPaid()) {
                throw new \DomainException('order.error.not_paid');
            }
            $this->invoices->issueInvoice($order);
        }, 'admin.flash.invoice_issued');
    }

    #[AdminRoute(path: '/document/{documentId}', name: 'document', options: ['methods' => ['GET']])]
    public function document(Request $request): Response
    {
        $id = (string) $request->attributes->get('documentId');
        $document = Uuid::isValid($id) ? ($this->em->find(Invoice::class, Uuid::fromString($id)) ?? $this->em->find(CreditNote::class, Uuid::fromString($id))) : null;
        if (!$document instanceof Invoice && !$document instanceof CreditNote) {
            throw $this->createNotFoundException();
        }
        $response = new Response($this->invoices->readPdf($document));
        $response->headers->set('Content-Type', 'application/pdf');
        $response->headers->set('Content-Disposition', HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_INLINE, $document->getNumber().'.pdf'));

        return $response;
    }

    #[AdminRoute(path: '/document/{documentId}/xrechnung', name: 'xrechnung', options: ['methods' => ['GET']])]
    public function xrechnung(Request $request, EInvoice $einvoice): Response
    {
        $id = (string) $request->attributes->get('documentId');
        $invoice = Uuid::isValid($id) ? $this->em->find(Invoice::class, Uuid::fromString($id)) : null;
        if (!$invoice instanceof Invoice) {
            throw $this->createNotFoundException();
        }

        return new Response($einvoice->xrechnung($invoice), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $invoice->getNumber().'-xrechnung.xml'),
        ]);
    }

    /**
     * @param AdminContext<Order>   $context
     * @param callable(Order): void $action
     */
    private function act(AdminContext $context, Request $request, callable $action, string $successMessage): RedirectResponse
    {
        /** @var Order $order */
        $order = $context->getEntity()->getInstance();
        if (!$this->isCsrfTokenValid('order_action', $request->request->getString('_token'))) {
            $this->addFlash('danger', 'flash.invalid_csrf');
        } else {
            try {
                $this->em->wrapInTransaction(function () use ($action, $order): void {
                    $action($order);
                    $this->em->flush();
                });
                $this->addFlash('success', $successMessage);
            } catch (\DomainException|LogicException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->redirect($this->urls->setController(self::class)->setAction(Action::DETAIL)->setEntityId($order->getId())->generateUrl());
    }

    private function author(): string
    {
        $user = $this->getUser();

        return $user instanceof AdminUser ? $user->getEmail() : 'admin';
    }

    /**
     * @param list<OrderState|PaymentState|ShippingState> $cases
     *
     * @return array<string, string>
     */
    private function choices(array $cases): array
    {
        $choices = [];
        foreach ($cases as $case) {
            $choices[$case->label()] = $case->value;
        }

        return $choices;
    }
}
