<?php

declare(strict_types=1);

namespace App\Shipping\UI\Admin;

use App\Shipping\Domain\ShippingZone;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\CountryField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * @extends AbstractCrudController<ShippingZone>
 */
#[IsGranted('ROLE_SHOP_MANAGER')]
final class ShippingZoneCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return ShippingZone::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.entity.shipping_zone')
            ->setEntityLabelInPlural('admin.entity.shipping_zones')
            ->setDefaultSort(['position' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('name', 'admin.field.name');
        yield CountryField::new('countries', 'admin.field.countries')->setFormTypeOption('multiple', true)->showFlag(false);
        yield IntegerField::new('position', 'admin.field.position');
    }
}
