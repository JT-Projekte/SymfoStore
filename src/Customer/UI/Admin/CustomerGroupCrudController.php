<?php

declare(strict_types=1);

namespace App\Customer\UI\Admin;

use App\Customer\Domain\CustomerGroup;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * @extends AbstractCrudController<CustomerGroup>
 */
#[IsGranted('ROLE_SHOP_MANAGER')]
final class CustomerGroupCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return CustomerGroup::class;
    }

    public function createEntity(string $entityFqcn): CustomerGroup
    {
        return new CustomerGroup('', '');
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.entity.customer_group')
            ->setEntityLabelInPlural('admin.entity.customer_groups');
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('name', 'admin.field.name');
        yield TextField::new('code', 'admin.field.code');
        yield BooleanField::new('displayNetPrices', 'admin.field.display_net_prices');
    }
}
