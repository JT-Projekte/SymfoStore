<?php

declare(strict_types=1);

namespace App\Shipping\UI\Admin\Form;

use App\Shared\UI\Form\LocaleChoiceType;
use App\Shipping\Domain\ShippingMethodTranslation;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<ShippingMethodTranslation>
 */
final class ShippingMethodTranslationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('locale', LocaleChoiceType::class, ['label' => 'admin.field.locale'])
            ->add('name', TextType::class, ['label' => 'admin.field.name'])
            ->add('description', TextType::class, ['label' => 'admin.field.delivery_time', 'required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ShippingMethodTranslation::class,
            'empty_data' => static fn (FormInterface $form): ShippingMethodTranslation => new ShippingMethodTranslation((string) $form->get('locale')->getData()),
        ]);
    }
}
