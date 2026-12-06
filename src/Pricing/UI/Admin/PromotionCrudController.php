<?php

declare(strict_types=1);

namespace App\Pricing\UI\Admin;

use App\Pricing\Domain\Promotion;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * @extends AbstractCrudController<Promotion>
 */
#[IsGranted('ROLE_SHOP_MANAGER')]
final class PromotionCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Promotion::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.entity.promotion')
            ->setEntityLabelInPlural('admin.entity.promotions')
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setHelp('index', 'admin.help.promotions');
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('name', 'admin.field.name');
        yield TextField::new('label', 'admin.field.customer_label')->setHelp('admin.help.promotion_label')->hideOnIndex();
        yield BooleanField::new('active', 'admin.field.active');
        yield ChoiceField::new('discountType', 'admin.field.type')->setChoices([
            'admin.promotion.percentage' => Promotion::PERCENTAGE,
            'admin.promotion.fixed' => Promotion::FIXED,
        ]);
        yield IntegerField::new('value', 'admin.field.value')->setHelp('admin.help.coupon_value');
        yield AssociationField::new('categories', 'admin.field.categories')->setHelp('admin.help.promotion_categories')->hideOnIndex();
        yield AssociationField::new('customerGroup', 'admin.field.customer_group')->setHelp('admin.help.promotion_group')->hideOnIndex();
        yield IntegerField::new('minimumSubtotal', 'admin.field.min_order_value')->setHelp('admin.help.minor_units')->hideOnIndex();
        yield DateTimeField::new('startsAt', 'admin.field.valid_from');
        yield DateTimeField::new('endsAt', 'admin.field.valid_until');
    }
}
