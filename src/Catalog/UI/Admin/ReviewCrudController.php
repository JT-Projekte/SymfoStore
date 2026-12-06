<?php

declare(strict_types=1);

namespace App\Catalog\UI\Admin;

use App\Catalog\Domain\Review;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Moderation: new reviews are pending until approved. Text and rating stay as written;
 * the merchant can only publish, reject and answer.
 *
 * @extends AbstractCrudController<Review>
 */
#[IsGranted('ROLE_SUPPORT')]
final class ReviewCrudController extends AbstractCrudController
{
    private const array STATES = [
        'review.state.pending' => Review::PENDING,
        'review.state.approved' => Review::APPROVED,
        'review.state.rejected' => Review::REJECTED,
    ];

    public static function getEntityFqcn(): string
    {
        return Review::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.entity.review')
            ->setEntityLabelInPlural('admin.entity.reviews')
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setSearchFields(['title', 'body', 'authorName']);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions->disable(Action::NEW)->add(Crud::PAGE_INDEX, Action::DETAIL);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add(ChoiceFilter::new('status', 'admin.field.state')->setChoices(self::STATES));
    }

    public function configureFields(string $pageName): iterable
    {
        yield DateTimeField::new('createdAt', 'admin.field.created_at')->hideOnForm();
        yield AssociationField::new('product', 'admin.field.product')->hideOnForm();
        yield IntegerField::new('rating', 'review.rating')->hideOnForm();
        yield TextField::new('title', 'review.title')->hideOnForm();
        yield TextareaField::new('body', 'review.body')->hideOnForm()->hideOnIndex();
        yield TextField::new('authorName', 'review.author_name')->hideOnForm();
        yield ChoiceField::new('status', 'admin.field.state')->setChoices(self::STATES)->renderAsBadges([
            Review::PENDING => 'warning', Review::APPROVED => 'success', Review::REJECTED => 'secondary',
        ]);
        yield TextareaField::new('reply', 'admin.field.review_reply')->setHelp('admin.help.review_reply')->hideOnIndex();
    }
}
