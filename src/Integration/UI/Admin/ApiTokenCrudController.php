<?php

declare(strict_types=1);

namespace App\Integration\UI\Admin;

use App\Integration\Domain\ApiToken;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @extends AbstractCrudController<ApiToken>
 */
#[IsGranted('ROLE_ADMIN')]
final class ApiTokenCrudController extends AbstractCrudController
{
    public function __construct(private readonly TranslatorInterface $translator)
    {
    }

    public static function getEntityFqcn(): string
    {
        return ApiToken::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.entity.api_token')
            ->setEntityLabelInPlural('admin.entity.api_tokens')
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setHelp('index', 'admin.help.api_tokens');
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions->add(Crud::PAGE_INDEX, Action::DETAIL);
    }

    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        \assert($entityInstance instanceof ApiToken);
        parent::persistEntity($entityManager, $entityInstance);
        // Shown exactly once – only the hash is stored.
        $this->addFlash('warning', $this->translator->trans('admin.flash.api_token_created', ['token' => (string) $entityInstance->getPlainToken()]));
        $entityInstance->forgetPlainToken();
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('name', 'admin.field.name');
        yield ChoiceField::new('scope', 'admin.field.scope')->setChoices(['admin.api.scope_read' => ApiToken::READ, 'admin.api.scope_write' => ApiToken::WRITE]);
        yield TextField::new('prefix', 'admin.field.token')->hideOnForm()->formatValue(static fn (?string $v): string => $v.'…');
        yield BooleanField::new('active', 'admin.field.active')->hideWhenCreating();
        yield DateTimeField::new('createdAt', 'admin.field.created_at')->hideOnForm();
        yield DateTimeField::new('lastUsedAt', 'admin.field.last_used_at')->hideOnForm();
    }
}
