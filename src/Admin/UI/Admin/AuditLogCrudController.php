<?php

declare(strict_types=1);

namespace App\Admin\UI\Admin;

use App\Admin\Domain\AuditLogEntry;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CodeEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\DateTimeFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\TextFilter;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Read-only audit trail of back-office changes.
 *
 * @extends AbstractCrudController<AuditLogEntry>
 */
#[IsGranted('ROLE_ADMIN')]
final class AuditLogCrudController extends AbstractCrudController
{
    private const array ACTIONS = [
        'admin.audit.create' => AuditLogEntry::CREATE,
        'admin.audit.update' => AuditLogEntry::UPDATE,
        'admin.audit.delete' => AuditLogEntry::DELETE,
    ];

    public static function getEntityFqcn(): string
    {
        return AuditLogEntry::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.entity.audit_entry')
            ->setEntityLabelInPlural('admin.entity.audit_log')
            ->setDefaultSort(['occurredAt' => 'DESC'])
            ->setSearchFields(['actor', 'entityType', 'entityId', 'label']);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions->disable(Action::NEW, Action::EDIT, Action::DELETE, Action::BATCH_DELETE)->add(Crud::PAGE_INDEX, Action::DETAIL);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(DateTimeFilter::new('occurredAt', 'admin.field.occurred_at'))
            ->add(TextFilter::new('actor', 'admin.field.actor'))
            ->add(TextFilter::new('entityType', 'admin.field.entity_type'))
            ->add(ChoiceFilter::new('action', 'admin.field.action')->setChoices(self::ACTIONS));
    }

    public function configureFields(string $pageName): iterable
    {
        yield DateTimeField::new('occurredAt', 'admin.field.occurred_at');
        yield TextField::new('actor', 'admin.field.actor');
        yield ChoiceField::new('action', 'admin.field.action')->setChoices(self::ACTIONS)->renderAsBadges([
            AuditLogEntry::CREATE => 'success', AuditLogEntry::UPDATE => 'info', AuditLogEntry::DELETE => 'danger',
        ]);
        yield TextField::new('entityType', 'admin.field.entity_type');
        yield TextField::new('label', 'admin.field.name');
        yield TextField::new('entityId', 'admin.field.id')->onlyOnDetail();
        yield CodeEditorField::new('changesJson', 'admin.field.changes')->onlyOnDetail()->setLanguage('js');
    }
}
