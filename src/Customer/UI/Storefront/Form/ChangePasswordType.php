<?php

declare(strict_types=1);

namespace App\Customer\UI\Storefront\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @extends AbstractType<array<string, mixed>>
 */
final class ChangePasswordType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        if ($options['require_current']) {
            $builder->add('currentPassword', PasswordType::class, [
                'label' => 'customer.field.current_password',
                'constraints' => [new UserPassword(message: 'customer.password.wrong_current')],
                'attr' => ['autocomplete' => 'current-password'],
            ]);
        }
        $builder->add('plainPassword', RepeatedType::class, [
            'type' => PasswordType::class,
            'invalid_message' => 'customer.password.mismatch',
            'first_options' => ['label' => 'customer.field.new_password', 'help' => 'customer.password.help', 'attr' => ['autocomplete' => 'new-password']],
            'second_options' => ['label' => 'customer.field.password_repeat', 'attr' => ['autocomplete' => 'new-password']],
            'constraints' => [new Assert\NotBlank(), new Assert\Length(min: 10, max: 4096), new Assert\NotCompromisedPassword(skipOnError: true)],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['require_current' => true]);
        $resolver->setAllowedTypes('require_current', 'bool');
    }
}
