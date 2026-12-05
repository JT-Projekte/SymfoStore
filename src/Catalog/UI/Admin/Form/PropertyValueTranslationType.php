<?php

declare(strict_types=1);

namespace App\Catalog\UI\Admin\Form;

use App\Catalog\Domain\PropertyValueTranslation;
use App\Shared\UI\Form\LocaleChoiceType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<PropertyValueTranslation>
 */
final class PropertyValueTranslationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('locale', LocaleChoiceType::class, ['label' => 'admin.field.locale'])
            ->add('value', TextType::class, ['label' => 'admin.field.value']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => PropertyValueTranslation::class,
            'empty_data' => static fn (FormInterface $form): PropertyValueTranslation => new PropertyValueTranslation((string) $form->get('locale')->getData()),
        ]);
    }
}
