<?php

declare(strict_types=1);

namespace App\Order\UI\Admin;

use App\Admin\Domain\AdminUser;
use App\Order\Application\OrderWorkflow;
use App\Order\Domain\OrderReturn;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ArrayField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Withdrawal declarations and returns.
 *
 * @extends AbstractCrudController<OrderReturn>
 */
#[IsGranted('ROLE_SUPPORT')]
final class OrderReturnCrudController extends AbstractCrudController
{
    private const array STATES = [
        'return.state.requested' => OrderReturn::STATE_REQUESTED,
        'return.state.accepted' => OrderReturn::STATE_ACCEPTED,
        'return.state.received' => OrderReturn::STATE_RECEIVED,
        'return.state.rejected' => OrderReturn::STATE_REJECTED,
        'return.state.closed' => OrderReturn::STATE_CLOSED,
    ];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly OrderWorkflow $workflow,
        private readonly AdminUrlGenerator $urls,
        private readonly ClockInterface $clock,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return OrderReturn::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.entity.return')
            ->setEntityLabelInPlural('admin.entity.returns')
            ->setDefaultSort(['requestedAt' => 'DESC'])
            ->overrideTemplate('crud/detail', 'admin/order/return_detail.html.twig');
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions->disable(Action::NEW, Action::EDIT, Action::DELETE, Action::BATCH_DELETE)->add(Crud::PAGE_INDEX, Action::DETAIL);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add(ChoiceFilter::new('state', 'admin.field.state')->setChoices(self::STATES));
    }

    public function configureFields(string $pageName): iterable
    {
        yield DateTimeField::new('requestedAt', 'admin.field.requested_at');
        yield TextField::new('orderNumber', 'admin.field.order_number');
        yield TextField::new('email', 'admin.field.email');
        yield ChoiceField::new('state', 'admin.field.state')->setChoices(self::STATES)->renderAsBadges();
        yield TextField::new('channel', 'admin.field.channel');
        yield ArrayField::new('items', 'admin.field.items')->onlyOnDetail();
        yield TextField::new('reason', 'admin.order.reason')->onlyOnDetail();
    }

    /**
     * @param AdminContext<OrderReturn> $context
     */
    #[AdminRoute(path: '/{entityId}/state', name: 'state', options: ['methods' => ['POST']])]
    public function changeState(AdminContext $context, Request $request): RedirectResponse
    {
        $return = $context->getEntity()->getInstance();
        \assert($return instanceof OrderReturn);
        $state = $request->request->getString('state');
        if ($this->isCsrfTokenValid('return_action', $request->request->getString('_token')) && \in_array($state, self::STATES, true)) {
            $this->em->wrapInTransaction(function () use ($return, $state, $request): void {
                $return->changeState($state, $this->clock->now(), $request->request->getString('note'));
                $order = $return->getOrder();
                if (OrderReturn::STATE_RECEIVED === $state && $this->workflow->can($order, 'return')) {
                    $user = $this->getUser();
                    $this->workflow->markReturned($order, $user instanceof AdminUser ? $user->getEmail() : 'admin');
                }
                $this->em->flush();
            });
            $this->addFlash('success', 'admin.flash.return_updated');
        }

        return $this->redirect($this->urls->setController(self::class)->setAction(Action::DETAIL)->setEntityId($return->getId())->generateUrl());
    }
}
