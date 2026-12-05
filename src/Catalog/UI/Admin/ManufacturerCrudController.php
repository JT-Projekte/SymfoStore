<?php

declare(strict_types=1);

namespace App\Catalog\UI\Admin;

use App\Catalog\Domain\Manufacturer;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\SlugField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\UrlField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * @extends AbstractCrudController<Manufacturer>
 */
#[IsGranted('ROLE_SHOP_MANAGER')]
final class ManufacturerCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Manufacturer::class;
    }

    public function createEntity(string $entityFqcn): Manufacturer
    {
        return new Manufacturer('', '');
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.entity.manufacturer')
            ->setEntityLabelInPlural('admin.entity.manufacturers')
            ->setDefaultSort(['name' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('name', 'admin.field.name');
        yield SlugField::new('slug', 'admin.field.slug')->setTargetFieldName('name')->hideOnIndex();
        yield UrlField::new('website', 'admin.field.website')->hideOnIndex();
        yield AssociationField::new('logo', 'admin.field.logo')->hideOnIndex();
        yield BooleanField::new('active', 'admin.field.active');
    }
}
