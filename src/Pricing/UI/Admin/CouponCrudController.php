<?php

declare(strict_types=1);

namespace App\Pricing\UI\Admin;

use App\Pricing\Domain\Coupon;
use App\Pricing\Domain\CouponType;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * @extends AbstractCrudController<Coupon>
 */
#[IsGranted('ROLE_SHOP_MANAGER')]
final class CouponCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Coupon::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.entity.coupon')
            ->setEntityLabelInPlural('admin.entity.coupons')
            ->setSearchFields(['code', 'description'])
            ->setDefaultSort(['createdAt' => 'DESC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('code', 'admin.field.code')->setHelp('admin.help.coupon_code');
        yield ChoiceField::new('type', 'admin.field.type')->setChoices([
            'admin.coupon_type.percent' => CouponType::Percent,
            'admin.coupon_type.fixed' => CouponType::Fixed,
            'admin.coupon_type.free_shipping' => CouponType::FreeShipping,
        ]);
        yield IntegerField::new('value', 'admin.field.value')->setHelp('admin.help.coupon_value');
        yield TextField::new('description', 'admin.field.description')->hideOnIndex();
        yield BooleanField::new('active', 'admin.field.active');
        yield IntegerField::new('minOrderValue', 'admin.field.min_order_value')->setHelp('admin.help.minor_units')->hideOnIndex();
        yield DateTimeField::new('validFrom', 'admin.field.valid_from')->hideOnIndex();
        yield DateTimeField::new('validUntil', 'admin.field.valid_until');
        yield IntegerField::new('usageLimit', 'admin.field.usage_limit')->hideOnIndex();
        yield IntegerField::new('perCustomerLimit', 'admin.field.per_customer_limit')->hideOnIndex();
        yield IntegerField::new('usedCount', 'admin.field.used_count')->hideOnForm();
    }
}
