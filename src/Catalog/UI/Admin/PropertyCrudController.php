<?php

declare(strict_types=1);

namespace App\Catalog\UI\Admin;

use App\Catalog\Domain\Property;
use App\Catalog\Domain\PropertyType;
use App\Catalog\UI\Admin\Form\PropertyTranslationType;
use App\Catalog\UI\Admin\Form\PropertyValueType;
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
 * @extends AbstractCrudController<Property>
 */
#[IsGranted('ROLE_SHOP_MANAGER')]
final class PropertyCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Property::class;
    }

    public function createEntity(string $entityFqcn): Property
    {
        return new Property('');
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.entity.property')
            ->setEntityLabelInPlural('admin.entity.properties')
            ->setSearchFields(['code', 'translations.name'])
            ->setDefaultSort(['position' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield FormField::addColumn(6);
        yield Field::new('displayName', 'admin.field.name')->onlyOnIndex()
            ->formatValue(static fn ($v, Property $p): string => $p->getName());
        yield TextField::new('code', 'admin.field.code')->setHelp('admin.help.code');
        yield ChoiceField::new('type', 'admin.field.type')->setChoices([
            'admin.property_type.text' => PropertyType::Text,
            'admin.property_type.color' => PropertyType::Color,
        ]);
        yield BooleanField::new('filterable', 'admin.field.filterable');
        yield BooleanField::new('variantOption', 'admin.field.variant_option')->setHelp('admin.help.variant_option');
        yield IntegerField::new('position', 'admin.field.position');
        yield CollectionField::new('translations', 'admin.field.translations')
            ->setEntryType(PropertyTranslationType::class)
            ->setFormTypeOption('by_reference', false)
            ->setEntryIsComplex()
            ->onlyOnForms();
        yield FormField::addColumn(6);
        yield CollectionField::new('values', 'admin.field.values')
            ->setEntryType(PropertyValueType::class)
            ->setFormTypeOption('by_reference', false)
            ->setEntryIsComplex()
            ->hideOnIndex();
        yield IntegerField::new('valueCount', 'admin.field.values')->onlyOnIndex()
            ->formatValue(static fn ($v, Property $p): int => $p->getValues()->count());
    }
}
