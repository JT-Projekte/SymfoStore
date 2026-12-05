<?php

declare(strict_types=1);

namespace App\Admin\UI\Admin;

use App\Admin\Domain\AdminRole;
use App\Admin\Domain\AdminUser;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\Field;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @extends AbstractCrudController<AdminUser>
 */
#[IsGranted('ROLE_ADMIN')]
final class AdminUserCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly UserPasswordHasherInterface $hasher,
        private readonly EntityManagerInterface $em,
        private readonly AdminUrlGenerator $adminUrlGenerator,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return AdminUser::class;
    }

    public function createEntity(string $entityFqcn): AdminUser
    {
        return new AdminUser('', '', [AdminRole::Support]);
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.entity.admin_user')
            ->setEntityLabelInPlural('admin.entity.admin_users');
    }

    public function configureActions(Actions $actions): Actions
    {
        $reset2fa = Action::new('resetTotp', 'admin.action.reset_2fa', 'fa fa-key')
            ->linkToCrudAction('resetTotp')
            ->askConfirmation('admin.confirm.reset_2fa');

        return $actions->add(Crud::PAGE_EDIT, $reset2fa);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('name', 'admin.field.name');
        yield EmailField::new('email', 'admin.field.email');
        yield ChoiceField::new('roleNames', 'admin.field.roles')
            ->setChoices(AdminRole::choices())
            ->allowMultipleChoices()
            ->renderExpanded()
            ->renderAsBadges();
        yield ChoiceField::new('locale', 'admin.field.locale')->setChoices(['Deutsch' => 'de', 'English' => 'en'])->hideOnIndex();
        yield BooleanField::new('active', 'admin.field.active');
        yield Field::new('totp', 'admin.field.two_factor')->hideOnForm()
            ->formatValue(static fn ($v, AdminUser $u): string => $u->isTotpAuthenticationEnabled() ? '✔' : '—');
        yield DateTimeField::new('lastLoginAt', 'admin.field.last_login')->hideOnForm();
        yield Field::new('plainPassword', 'admin.field.password')
            ->setFormType(RepeatedType::class)
            ->setFormTypeOptions([
                'type' => PasswordType::class,
                'mapped' => false,
                'required' => Crud::PAGE_NEW === $pageName,
                'first_options' => ['label' => 'admin.field.password', 'hash_property_path' => null],
                'second_options' => ['label' => 'admin.field.password_repeat'],
                'constraints' => Crud::PAGE_NEW === $pageName
                    ? [new Assert\NotBlank(), new Assert\Length(min: 12), new Assert\NotCompromisedPassword()]
                    : [new Assert\Length(min: 12)],
            ])
            ->onlyOnForms();
    }

    /**
     * @return FormBuilderInterface<mixed>
     */
    public function createNewFormBuilder(EntityDto $entityDto, KeyValueStore $formOptions, AdminContext $context): FormBuilderInterface
    {
        return $this->addPasswordListener(parent::createNewFormBuilder($entityDto, $formOptions, $context));
    }

    /**
     * @return FormBuilderInterface<mixed>
     */
    public function createEditFormBuilder(EntityDto $entityDto, KeyValueStore $formOptions, AdminContext $context): FormBuilderInterface
    {
        return $this->addPasswordListener(parent::createEditFormBuilder($entityDto, $formOptions, $context));
    }

    /**
     * @param AdminContext<AdminUser> $context
     */
    #[AdminRoute(path: '/{entityId}/reset-2fa', name: 'reset_totp', options: ['methods' => ['GET']])]
    public function resetTotp(AdminContext $context, Request $request): RedirectResponse
    {
        $user = $context->getEntity()->getInstance();
        if ($user instanceof AdminUser) {
            $user->resetTotp();
            $this->em->flush();
            $this->addFlash('success', 'admin.flash.totp_reset');
        }

        return $this->redirect($this->adminUrlGenerator->setController(self::class)->setAction(Action::INDEX)->generateUrl());
    }

    /**
     * @param FormBuilderInterface<mixed> $builder
     *
     * @return FormBuilderInterface<mixed>
     */
    private function addPasswordListener(FormBuilderInterface $builder): FormBuilderInterface
    {
        $builder->addEventListener(FormEvents::POST_SUBMIT, function (FormEvent $event): void {
            $form = $event->getForm();
            $user = $event->getData();
            if (!$user instanceof AdminUser || !$form->isValid()) {
                return;
            }
            $plain = $form->get('plainPassword')->getData();
            if (\is_string($plain) && '' !== $plain) {
                $user->setPassword($this->hasher->hashPassword($user, $plain));
            }
        });

        return $builder;
    }
}
