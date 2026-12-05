<?php

declare(strict_types=1);

namespace App\Catalog\UI\Admin\Form;

use App\Catalog\Domain\CategoryTranslation;
use App\Shared\UI\Form\LocaleChoiceType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<CategoryTranslation>
 */
final class CategoryTranslationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('locale', LocaleChoiceType::class, ['label' => 'admin.field.locale'])
            ->add('name', TextType::class, ['label' => 'admin.field.name'])
            ->add('slug', TextType::class, ['label' => 'admin.field.slug', 'required' => false, 'help' => 'admin.help.slug'])
            ->add('description', TextareaType::class, ['label' => 'admin.field.description', 'required' => false, 'attr' => ['rows' => 5]])
            ->add('metaTitle', TextType::class, ['label' => 'admin.field.meta_title', 'required' => false])
            ->add('metaDescription', TextareaType::class, ['label' => 'admin.field.meta_description', 'required' => false, 'attr' => ['rows' => 2]])
            ->addEventSubscriber(new SlugFromNameSubscriber());
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => CategoryTranslation::class,
            'empty_data' => static fn (FormInterface $form): CategoryTranslation => new CategoryTranslation((string) $form->get('locale')->getData()),
        ]);
    }
}
