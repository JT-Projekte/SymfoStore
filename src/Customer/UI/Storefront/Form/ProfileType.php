<?php

declare(strict_types=1);

namespace App\Customer\UI\Storefront\Form;

use App\Customer\Domain\Customer;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @extends AbstractType<Customer>
 */
final class ProfileType extends AbstractType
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
            ->add('firstName', TextType::class, ['label' => 'customer.field.first_name', 'constraints' => [new Assert\NotBlank(), new Assert\Length(max: 100)]])
            ->add('lastName', TextType::class, ['label' => 'customer.field.last_name', 'constraints' => [new Assert\NotBlank(), new Assert\Length(max: 100)]]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Customer::class]);
    }
}
