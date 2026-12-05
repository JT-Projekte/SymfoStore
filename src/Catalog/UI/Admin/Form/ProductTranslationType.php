<?php

declare(strict_types=1);

namespace App\Catalog\UI\Admin\Form;

use App\Catalog\Domain\ProductTranslation;
use App\Shared\UI\Form\LocaleChoiceType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<ProductTranslation>
 */
final class ProductTranslationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('locale', LocaleChoiceType::class, ['label' => 'admin.field.locale'])
            ->add('name', TextType::class, ['label' => 'admin.field.name'])
            ->add('slug', TextType::class, ['label' => 'admin.field.slug', 'required' => false, 'help' => 'admin.help.slug'])
            ->add('shortDescription', TextareaType::class, ['label' => 'admin.field.short_description', 'required' => false, 'attr' => ['rows' => 3]])
            ->add('description', TextareaType::class, ['label' => 'admin.field.description', 'required' => false, 'attr' => ['rows' => 10], 'help' => 'admin.help.html_allowed'])
            ->add('metaTitle', TextType::class, ['label' => 'admin.field.meta_title', 'required' => false, 'attr' => ['maxlength' => 160]])
            ->add('metaDescription', TextareaType::class, ['label' => 'admin.field.meta_description', 'required' => false, 'attr' => ['rows' => 2, 'maxlength' => 320]])
            ->addEventSubscriber(new SlugFromNameSubscriber());
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ProductTranslation::class,
            'empty_data' => static fn (FormInterface $form): ProductTranslation => new ProductTranslation((string) $form->get('locale')->getData()),
        ]);
    }
}
