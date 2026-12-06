<?php

declare(strict_types=1);

namespace App\Catalog\UI\Admin;

use App\Catalog\Application\MediaUploader;
use App\Catalog\Domain\Product;
use App\Catalog\Domain\ProductType;
use App\Catalog\Domain\PropertyValue;
use App\Catalog\UI\Admin\Form\ProductMediaType;
use App\Catalog\UI\Admin\Form\ProductTranslationType;
use App\Catalog\UI\Admin\Form\ProductVariantType;
use App\Pricing\Domain\TaxClass;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FieldCollection;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FilterCollection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\SearchDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\Field;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\BooleanFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter;
use Psr\Clock\ClockInterface;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @extends AbstractCrudController<Product>
 */
#[IsGranted('ROLE_SHOP_MANAGER')]
final class ProductCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly MediaUploader $mediaUploader,
        private readonly ClockInterface $clock,
        private readonly EntityManagerInterface $em,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Product::class;
    }

    public function createEntity(string $entityFqcn): Product
    {
        $repository = $this->em->getRepository(TaxClass::class);
        $taxClass = $repository->findOneBy(['isDefault' => true]) ?? $repository->findOneBy([]);
        if (!$taxClass instanceof TaxClass) {
            throw new \RuntimeException('Create a tax class first.');
        }

        return new Product(ProductType::Physical, $taxClass);
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.entity.product')
            ->setEntityLabelInPlural('admin.entity.products')
            ->setSearchFields(['translations.name', 'variants.sku', 'variants.ean'])
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setFormOptions(['validation_groups' => ['Default']]);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->update(Crud::PAGE_INDEX, Action::DELETE, static fn (Action $a): Action => $a->setLabel('admin.action.archive'));
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(BooleanFilter::new('active', 'admin.field.active'))
            ->add(ChoiceFilter::new('type', 'admin.field.type')->setChoices(array_combine(
                array_map(static fn (ProductType $t): string => $t->label(), ProductType::cases()),
                ProductType::cases(),
            )))
            ->add(EntityFilter::new('categories', 'admin.field.categories'))
            ->add(EntityFilter::new('manufacturer', 'admin.field.manufacturer'));
    }

    public function createIndexQueryBuilder(SearchDto $searchDto, EntityDto $entityDto, FieldCollection $fields, FilterCollection $filters): QueryBuilder
    {
        return parent::createIndexQueryBuilder($searchDto, $entityDto, $fields, $filters)
            ->leftJoin('entity.translations', 'tr')->addSelect('tr')
            ->leftJoin('entity.variants', 'va')->addSelect('va');
    }

    public function configureFields(string $pageName): iterable
    {
        yield FormField::addTab('admin.tab.general');
        yield Field::new('name', 'admin.field.name')->onlyOnIndex()
            ->formatValue(static fn ($v, Product $p): string => $p->getName());
        yield ChoiceField::new('type', 'admin.field.type')
            ->setChoices(array_combine(array_map(static fn (ProductType $t): string => $t->label(), ProductType::cases()), ProductType::cases()))
            ->renderAsBadges();
        yield BooleanField::new('active', 'admin.field.active');
        yield BooleanField::new('featured', 'admin.field.featured')->hideOnIndex();
        yield BooleanField::new('withdrawalExcluded', 'admin.field.withdrawal_excluded')->hideOnIndex()->setHelp('admin.help.withdrawal_excluded');
        yield IntegerField::new('deliveryDaysMin', 'admin.field.delivery_days_min')->hideOnIndex()->setHelp('admin.help.delivery_days');
        yield IntegerField::new('deliveryDaysMax', 'admin.field.delivery_days_max')->hideOnIndex();
        yield AssociationField::new('crossSelling', 'admin.field.cross_selling')->hideOnIndex()->setHelp('admin.help.cross_selling')->autocomplete();
        yield AssociationField::new('taxClass', 'admin.field.tax_class')->hideOnIndex();
        yield AssociationField::new('manufacturer', 'admin.field.manufacturer')->hideOnIndex();
        yield AssociationField::new('mainCategory', 'admin.field.main_category')->hideOnIndex()
            ->setHelp('admin.help.main_category');
        yield AssociationField::new('categories', 'admin.field.categories')
            ->setFormTypeOption('by_reference', false)->autocomplete();
        yield TextField::new('variantCount', 'admin.field.variants')->onlyOnIndex()
            ->formatValue(static fn ($v, Product $p): string => (string) $p->getVariants()->count());
        yield DateTimeField::new('updatedAt', 'admin.field.updated_at')->onlyOnIndex();
        yield Field::new('id', 'admin.field.seo_snippet')->onlyOnDetail()->setTemplatePath('admin/field/seo_snippet.html.twig');

        yield FormField::addTab('admin.tab.texts');
        yield CollectionField::new('translations', 'admin.field.translations')
            ->setEntryType(ProductTranslationType::class)
            ->setFormTypeOption('by_reference', false)
            ->setEntryIsComplex()
            ->renderExpanded()
            ->onlyOnForms();

        yield FormField::addTab('admin.tab.variants');
        yield CollectionField::new('variants', 'admin.field.variants')
            ->setEntryType(ProductVariantType::class)
            ->setFormTypeOption('by_reference', false)
            ->setEntryIsComplex()
            ->renderExpanded()
            ->setHelp('admin.help.variants')
            ->onlyOnForms();

        yield FormField::addTab('admin.tab.properties');
        yield AssociationField::new('propertyValues', 'admin.field.properties')
            ->setFormTypeOption('by_reference', false)
            ->setFormTypeOption('choice_label', static fn (PropertyValue $v): string => (string) $v)
            ->onlyOnForms();

        yield FormField::addTab('admin.tab.media');
        yield CollectionField::new('media', 'admin.field.media')
            ->setEntryType(ProductMediaType::class)
            ->setEntryIsComplex()
            ->setFormTypeOption('by_reference', false)
            ->allowAdd(false)
            ->onlyOnForms()
            ->setHelp('admin.help.media_remove');
        yield Field::new('newImages', 'admin.field.upload_images')
            ->setFormType(FileType::class)
            ->setFormTypeOptions([
                'mapped' => false,
                'multiple' => true,
                'required' => false,
                'attr' => ['accept' => implode(',', MediaUploader::ALLOWED_MIME_TYPES)],
                'constraints' => [new Assert\All([new Assert\Image(maxSize: '20M', mimeTypes: MediaUploader::ALLOWED_MIME_TYPES)])],
            ])
            ->onlyOnForms();
    }

    /**
     * @return FormBuilderInterface<mixed>
     */
    public function createNewFormBuilder(EntityDto $entityDto, KeyValueStore $formOptions, AdminContext $context): FormBuilderInterface
    {
        return $this->addUploadListener(parent::createNewFormBuilder($entityDto, $formOptions, $context));
    }

    /**
     * @return FormBuilderInterface<mixed>
     */
    public function createEditFormBuilder(EntityDto $entityDto, KeyValueStore $formOptions, AdminContext $context): FormBuilderInterface
    {
        return $this->addUploadListener(parent::createEditFormBuilder($entityDto, $formOptions, $context));
    }

    public function deleteEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        // Products are soft-deleted (archived): orders keep their snapshots anyway.
        \assert($entityInstance instanceof Product);
        $entityInstance->softDelete($this->clock->now());
        $entityInstance->setActive(false);
        $entityManager->flush();
    }

    /**
     * @param FormBuilderInterface<mixed> $builder
     *
     * @return FormBuilderInterface<mixed>
     */
    private function addUploadListener(FormBuilderInterface $builder): FormBuilderInterface
    {
        $builder->addEventListener(FormEvents::POST_SUBMIT, function (FormEvent $event): void {
            $form = $event->getForm();
            $product = $event->getData();
            if (!$product instanceof Product || !$form->isValid() || !$form->has('newImages')) {
                return;
            }
            /** @var list<UploadedFile> $files */
            $files = $form->get('newImages')->getData() ?? [];
            foreach ($files as $file) {
                $media = $this->mediaUploader->upload($file, $product->getName());
                $product->attachMedia($media);
            }
        });

        return $builder;
    }
}
