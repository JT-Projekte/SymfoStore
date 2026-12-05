<?php

declare(strict_types=1);

namespace App\Customer\UI\Storefront\Form;

use App\Customer\Application\RegistrationData;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<RegistrationData>
 */
final class RegistrationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('salutation', ChoiceType::class, [
                'label' => 'customer.field.salutation',
                'required' => false,
                'placeholder' => 'customer.salutation.none',
                'choices' => ['customer.salutation.mrs' => 'mrs', 'customer.salutation.mr' => 'mr', 'customer.salutation.diverse' => 'diverse'],
            ])
            ->add('firstName', TextType::class, ['label' => 'customer.field.first_name', 'attr' => ['autocomplete' => 'given-name']])
            ->add('lastName', TextType::class, ['label' => 'customer.field.last_name', 'attr' => ['autocomplete' => 'family-name']])
            ->add('email', EmailType::class, ['label' => 'customer.field.email', 'attr' => ['autocomplete' => 'email']])
            ->add('plainPassword', RepeatedType::class, [
                'type' => PasswordType::class,
                'invalid_message' => 'customer.password.mismatch',
                'first_options' => ['label' => 'customer.field.password', 'help' => 'customer.password.help', 'attr' => ['autocomplete' => 'new-password']],
                'second_options' => ['label' => 'customer.field.password_repeat', 'attr' => ['autocomplete' => 'new-password']],
            ])
            ->add('acceptPrivacy', CheckboxType::class, ['label' => 'customer.register.accept_privacy', 'label_html' => true, 'required' => true]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => RegistrationData::class]);
    }
}
