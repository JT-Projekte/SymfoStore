<?php

declare(strict_types=1);

namespace App\Customer\UI\Admin;

use App\Customer\Domain\Customer;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\Field;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter;
use Psr\Clock\ClockInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * @extends AbstractCrudController<Customer>
 */
#[IsGranted('ROLE_SUPPORT')]
final class CustomerCrudController extends AbstractCrudController
{
    public function __construct(private readonly ClockInterface $clock)
    {
    }

    public static function getEntityFqcn(): string
    {
        return Customer::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.entity.customer')
            ->setEntityLabelInPlural('admin.entity.customers')
            ->setSearchFields(['email', 'firstName', 'lastName'])
            ->setDefaultSort(['createdAt' => 'DESC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->disable(Action::NEW)
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->setPermission(Action::EDIT, 'ROLE_SHOP_MANAGER')
            ->setPermission(Action::DELETE, 'ROLE_ADMIN');
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add(EntityFilter::new('group', 'admin.field.customer_group'));
    }

    public function configureFields(string $pageName): iterable
    {
        yield EmailField::new('email', 'admin.field.email')->setDisabled(Crud::PAGE_EDIT === $pageName);
        yield TextField::new('firstName', 'admin.field.first_name');
        yield TextField::new('lastName', 'admin.field.last_name');
        yield AssociationField::new('group', 'admin.field.customer_group');
        yield Field::new('verified', 'admin.field.verified')->hideOnForm()
            ->formatValue(static fn ($v, Customer $c): string => $c->isVerified() ? '✔' : '—');
        yield BooleanField::new('newsletterOptIn', 'admin.field.newsletter')->hideOnForm()->renderAsSwitch(false);
        yield DateTimeField::new('newsletterOptInAt', 'admin.field.newsletter_opt_in_at')->onlyOnDetail();
        yield TextField::new('newsletterOptInIp', 'admin.field.newsletter_opt_in_ip')->onlyOnDetail();
        yield DateTimeField::new('lastLoginAt', 'admin.field.last_login')->hideOnForm();
        yield DateTimeField::new('deletionRequestedAt', 'admin.field.deletion_requested_at')->onlyOnDetail();
        yield DateTimeField::new('createdAt', 'admin.field.created_at')->hideOnForm();
    }

    public function deleteEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        \assert($entityInstance instanceof Customer);
        $entityInstance->softDelete($this->clock->now());
        $entityManager->flush();
    }
}
