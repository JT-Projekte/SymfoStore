<?php

declare(strict_types=1);

namespace App\Pricing\UI\Admin;

use App\Pricing\Domain\TaxClass;
use App\Pricing\UI\Admin\Form\TaxRateType;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * @extends AbstractCrudController<TaxClass>
 */
#[IsGranted('ROLE_ADMIN')]
final class TaxClassCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return TaxClass::class;
    }

    public function createEntity(string $entityFqcn): TaxClass
    {
        return new TaxClass('', '');
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.entity.tax_class')
            ->setEntityLabelInPlural('admin.entity.tax_classes');
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('name', 'admin.field.name');
        yield TextField::new('code', 'admin.field.code');
        yield BooleanField::new('isDefault', 'admin.field.default');
        yield CollectionField::new('rates', 'admin.field.tax_rates')
            ->setEntryType(TaxRateType::class)
            ->setFormTypeOption('by_reference', false)
            ->setEntryIsComplex();
    }
}
