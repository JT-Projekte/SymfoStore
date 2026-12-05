<?php

declare(strict_types=1);

namespace App\Shipping\UI\Admin;

use App\Shipping\Domain\Carrier;
use App\Shipping\Domain\ShippingMethod;
use App\Shipping\UI\Admin\Form\ShippingMethodTranslationType;
use App\Shipping\UI\Admin\Form\ShippingRateType;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\Field;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * @extends AbstractCrudController<ShippingMethod>
 */
#[IsGranted('ROLE_SHOP_MANAGER')]
final class ShippingMethodCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return ShippingMethod::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.entity.shipping_method')
            ->setEntityLabelInPlural('admin.entity.shipping_methods')
            ->setDefaultSort(['position' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield FormField::addColumn(6);
        yield Field::new('displayName', 'admin.field.name')->onlyOnIndex()
            ->formatValue(static fn ($v, ShippingMethod $m): string => $m->getName());
        yield TextField::new('code', 'admin.field.code');
        yield ChoiceField::new('carrier', 'admin.field.carrier')
            ->setChoices(array_combine(array_map(static fn (Carrier $c): string => $c->label(), Carrier::cases()), Carrier::cases()));
        yield BooleanField::new('active', 'admin.field.active');
        yield IntegerField::new('position', 'admin.field.position');
        yield IntegerField::new('freeShippingThreshold', 'admin.field.free_shipping_threshold')
            ->setHelp('admin.help.minor_units')->hideOnIndex();
        yield BooleanField::new('supportsPackstation', 'admin.field.packstation')->hideOnIndex();
        yield TextField::new('trackingUrlTemplate', 'admin.field.tracking_url_template')->setHelp('admin.help.tracking_url')->hideOnIndex();
        yield CollectionField::new('translations', 'admin.field.translations')
            ->setEntryType(ShippingMethodTranslationType::class)
            ->setFormTypeOption('by_reference', false)
            ->setEntryIsComplex()
            ->onlyOnForms();
        yield FormField::addColumn(6);
        yield CollectionField::new('rates', 'admin.field.shipping_rates')
            ->setEntryType(ShippingRateType::class)
            ->setFormTypeOption('by_reference', false)
            ->setEntryIsComplex()
            ->hideOnIndex();
    }
}
