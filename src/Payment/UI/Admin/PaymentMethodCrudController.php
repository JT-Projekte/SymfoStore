<?php

declare(strict_types=1);

namespace App\Payment\UI\Admin;

use App\Payment\Application\Gateway\PaymentGatewayRegistry;
use App\Payment\Domain\PaymentMethod;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\Field;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * @extends AbstractCrudController<PaymentMethod>
 */
#[IsGranted('ROLE_ADMIN')]
final class PaymentMethodCrudController extends AbstractCrudController
{
    public function __construct(private readonly PaymentGatewayRegistry $gateways)
    {
    }

    public static function getEntityFqcn(): string
    {
        return PaymentMethod::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.entity.payment_method')
            ->setEntityLabelInPlural('admin.entity.payment_methods')
            ->setDefaultSort(['position' => 'ASC'])
            ->setHelp('index', 'admin.help.payment_methods');
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('code', 'admin.field.code');
        yield ChoiceField::new('gateway', 'admin.field.gateway')->setChoices(['Stripe' => 'stripe', 'PayPal' => 'paypal', 'Vorkasse / Prepayment' => 'prepayment', 'Test' => 'test']);
        yield BooleanField::new('active', 'admin.field.active');
        yield IntegerField::new('position', 'admin.field.position');
        yield Field::new('configured', 'admin.field.gateway_configured')->hideOnForm()
            ->formatValue(fn ($v, PaymentMethod $m): string => $this->gateways->isAvailable($m->getGateway()) ? '✔' : '✘');
    }
}
