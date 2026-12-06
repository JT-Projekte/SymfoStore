<?php

declare(strict_types=1);

namespace App\Content\UI\Admin;

use App\Content\Domain\Page;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\SlugField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Blog posts and content pages (one entry per language).
 *
 * @extends AbstractCrudController<Page>
 */
#[IsGranted('ROLE_SHOP_MANAGER')]
final class PageCrudController extends AbstractCrudController
{
    private const array TYPES = ['admin.page.type_post' => Page::POST, 'admin.page.type_page' => Page::PAGE];

    public static function getEntityFqcn(): string
    {
        return Page::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.entity.page')
            ->setEntityLabelInPlural('admin.entity.pages')
            ->setDefaultSort(['publishedAt' => 'DESC'])
            ->setSearchFields(['title', 'slug'])
            ->setHelp('index', 'admin.help.pages');
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add(ChoiceFilter::new('type', 'admin.field.type')->setChoices(self::TYPES));
    }

    public function configureFields(string $pageName): iterable
    {
        yield ChoiceField::new('type', 'admin.field.type')->setChoices(self::TYPES);
        yield ChoiceField::new('locale', 'admin.field.locale')->setChoices(['Deutsch' => 'de', 'English' => 'en'])->setTranslatableChoices([]);
        yield TextField::new('title', 'admin.field.title');
        yield SlugField::new('slug', 'admin.field.slug')->setTargetFieldName('title')->hideOnIndex();
        yield TextareaField::new('excerpt', 'admin.field.excerpt')->hideOnIndex();
        yield TextEditorField::new('content', 'admin.field.content')->hideOnIndex();
        yield AssociationField::new('image', 'admin.field.image')->hideOnIndex();
        yield TextField::new('metaTitle', 'admin.field.meta_title')->hideOnIndex();
        yield TextareaField::new('metaDescription', 'admin.field.meta_description')->hideOnIndex();
        yield BooleanField::new('active', 'admin.field.active');
        yield DateTimeField::new('publishedAt', 'admin.field.published_at');
    }
}
