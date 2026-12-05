<?php

declare(strict_types=1);

namespace App\Content\UI\Admin;

use App\Admin\Domain\AdminUser;
use App\Content\Application\LegalTextProvider;
use App\Content\Domain\LegalText;
use App\Content\Domain\LegalTextType;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Legal texts are immutable: "new version" publishes a copy with an incremented version number.
 *
 * @extends AbstractCrudController<LegalText>
 */
#[IsGranted('ROLE_ADMIN')]
final class LegalTextCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly LegalTextProvider $provider,
        private readonly EntityManagerInterface $em,
        private readonly AdminUrlGenerator $urls,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return LegalText::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.entity.legal_text')
            ->setEntityLabelInPlural('admin.entity.legal_texts')
            ->setDefaultSort(['type' => 'ASC', 'locale' => 'ASC', 'version' => 'DESC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        $newVersion = Action::new('newVersion', 'admin.action.new_version', 'fa fa-code-branch')->linkToCrudAction('newVersion');

        return $actions
            ->disable(Action::NEW, Action::EDIT, Action::DELETE, Action::BATCH_DELETE)
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_INDEX, $newVersion)
            ->add(Crud::PAGE_DETAIL, $newVersion);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add(ChoiceFilter::new('type', 'admin.field.type')->setChoices(array_combine(
            array_map(static fn (LegalTextType $t): string => $t->label(), LegalTextType::cases()),
            LegalTextType::cases(),
        )));
    }

    public function configureFields(string $pageName): iterable
    {
        yield ChoiceField::new('type', 'admin.field.type')
            ->setChoices(array_combine(array_map(static fn (LegalTextType $t): string => $t->label(), LegalTextType::cases()), LegalTextType::cases()));
        yield TextField::new('locale', 'admin.field.locale');
        yield IntegerField::new('version', 'admin.field.version');
        yield TextField::new('title', 'admin.field.title');
        yield TextField::new('content', 'admin.field.content')->onlyOnDetail()->renderAsHtml();
        yield DateTimeField::new('publishedAt', 'admin.field.published_at');
        yield TextField::new('createdBy', 'admin.field.created_by')->onlyOnDetail();
    }

    #[AdminRoute(path: '/new-version', name: 'new_version', options: ['methods' => ['GET', 'POST']])]
    public function newVersion(Request $request): Response
    {
        $source = null;
        $entityId = $request->query->getString('entityId');
        if ('' !== $entityId) {
            $source = $this->em->find(LegalText::class, $entityId);
        }

        $form = $this->createFormBuilder([
            'type' => $source?->getType() ?? LegalTextType::Terms,
            'locale' => $source?->getLocale() ?? 'de',
            'title' => $source?->getTitle() ?? '',
            'content' => $source?->getContent() ?? '',
        ])
            ->add('type', EnumType::class, ['label' => 'admin.field.type', 'class' => LegalTextType::class, 'choice_label' => static fn (LegalTextType $t): string => $t->label()])
            ->add('locale', ChoiceType::class, ['label' => 'admin.field.locale', 'choices' => ['Deutsch' => 'de', 'English' => 'en']])
            ->add('title', TextType::class, ['label' => 'admin.field.title', 'constraints' => [new Assert\NotBlank()]])
            ->add('content', TextareaType::class, ['label' => 'admin.field.content', 'attr' => ['rows' => 20], 'constraints' => [new Assert\NotBlank()]])
            ->getForm();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var array{type: LegalTextType, locale: string, title: string, content: string} $data */
            $data = $form->getData();
            $user = $this->getUser();
            $this->provider->publish($data['type'], $data['locale'], $data['title'], $data['content'], $user instanceof AdminUser ? $user->getEmail() : null);
            $this->em->flush();
            $this->addFlash('success', 'admin.flash.legal_text_published');

            return $this->redirect($this->urls->setController(self::class)->setAction(Action::INDEX)->generateUrl());
        }

        return $this->render('admin/legal_text_form.html.twig', ['form' => $form]);
    }
}
