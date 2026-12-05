<?php

declare(strict_types=1);

namespace App\Catalog\UI\Admin\Form;

use App\Catalog\Domain\PropertyTranslation;
use App\Shared\UI\Form\LocaleChoiceType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<PropertyTranslation>
 */
final class PropertyTranslationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('locale', LocaleChoiceType::class, ['label' => 'admin.field.locale'])
            ->add('name', TextType::class, ['label' => 'admin.field.name']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => PropertyTranslation::class,
            'empty_data' => static fn (FormInterface $form): PropertyTranslation => new PropertyTranslation((string) $form->get('locale')->getData()),
        ]);
    }
}
