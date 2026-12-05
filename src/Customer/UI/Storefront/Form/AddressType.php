<?php

declare(strict_types=1);

namespace App\Customer\UI\Storefront\Form;

use App\Customer\Domain\Address;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\CountryType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<Address>
 */
final class AddressType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('company', TextType::class, ['label' => 'address.company', 'required' => false])
            ->add('firstName', TextType::class, ['label' => 'address.first_name'])
            ->add('lastName', TextType::class, ['label' => 'address.last_name'])
            ->add('street', TextType::class, ['label' => 'address.street', 'help' => 'address.packstation_help'])
            ->add('addition', TextType::class, ['label' => 'address.addition', 'required' => false])
            ->add('postalCode', TextType::class, ['label' => 'address.postal_code'])
            ->add('city', TextType::class, ['label' => 'address.city'])
            ->add('countryCode', CountryType::class, ['label' => 'address.country', 'preferred_choices' => ['DE', 'AT', 'CH']])
            ->add('phone', TelType::class, ['label' => 'address.phone', 'required' => false])
            ->add('defaultBilling', CheckboxType::class, ['label' => 'address.default_billing', 'required' => false])
            ->add('defaultShipping', CheckboxType::class, ['label' => 'address.default_shipping', 'required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Address::class]);
    }
}
