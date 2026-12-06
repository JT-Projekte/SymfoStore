<?php

declare(strict_types=1);

namespace App\Content\UI\Admin;

use App\Content\Domain\TranslationOverride;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Own wording for shop and e-mail texts, e.g. the subject of the order confirmation
 * ("email.order.confirmation.subject"). Placeholders like {number} keep working.
 *
 * @extends AbstractCrudController<TranslationOverride>
 */
#[IsGranted('ROLE_ADMIN')]
final class TranslationOverrideCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return TranslationOverride::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.entity.text_override')
            ->setEntityLabelInPlural('admin.entity.text_overrides')
            ->setDefaultSort(['translationKey' => 'ASC'])
            ->setSearchFields(['translationKey', 'message'])
            ->setHelp('index', 'admin.help.text_overrides');
    }

    public function configureFields(string $pageName): iterable
    {
        yield ChoiceField::new('locale', 'admin.field.locale')->setChoices(['Deutsch' => 'de', 'English' => 'en'])->setTranslatableChoices([]);
        yield TextField::new('translationKey', 'admin.field.translation_key')->setHelp('admin.help.translation_key');
        yield TextareaField::new('message', 'admin.field.text')->setHelp('admin.help.text_override');
    }
}
