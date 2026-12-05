<?php

declare(strict_types=1);

namespace App\Catalog\UI\Admin;

use App\Catalog\Application\CategoryTree;
use App\Catalog\Domain\Category;
use App\Catalog\UI\Admin\Form\CategoryTranslationType;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\Field;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * @extends AbstractCrudController<Category>
 */
#[IsGranted('ROLE_SHOP_MANAGER')]
final class CategoryCrudController extends AbstractCrudController
{
    public function __construct(private readonly CategoryTree $tree)
    {
    }

    public static function getEntityFqcn(): string
    {
        return Category::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.entity.category')
            ->setEntityLabelInPlural('admin.entity.categories')
            ->setSearchFields(['translations.name'])
            ->setDefaultSort(['position' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield FormField::addColumn(8);
        yield Field::new('path', 'admin.field.name')->onlyOnIndex()
            ->formatValue(static fn ($v, Category $c): string => implode(' › ', array_map(static fn (Category $n): string => $n->getName(), $c->getPath())));
        yield CollectionField::new('translations', 'admin.field.translations')
            ->setEntryType(CategoryTranslationType::class)
            ->setFormTypeOption('by_reference', false)
            ->setEntryIsComplex()
            ->renderExpanded()
            ->onlyOnForms();
        yield FormField::addColumn(4);
        yield AssociationField::new('parent', 'admin.field.parent')->setRequired(false);
        yield IntegerField::new('position', 'admin.field.position');
        yield BooleanField::new('active', 'admin.field.active');
        yield BooleanField::new('showInNavigation', 'admin.field.show_in_navigation');
        yield AssociationField::new('image', 'admin.field.image')->hideOnIndex();
    }

    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        parent::persistEntity($entityManager, $entityInstance);
        $this->tree->rebuild();
    }

    public function updateEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        parent::updateEntity($entityManager, $entityInstance);
        $this->tree->rebuild();
    }

    public function deleteEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        parent::deleteEntity($entityManager, $entityInstance);
        $this->tree->rebuild();
    }
}
