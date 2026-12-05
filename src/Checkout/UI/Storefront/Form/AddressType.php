<?php

declare(strict_types=1);

namespace App\Checkout\UI\Storefront\Form;

use App\Checkout\Application\AddressData;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Intl\Countries;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<AddressData>
 */
final class AddressType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var list<string> $countries */
        $countries = $options['countries'];
        /** @var string $prefix */
        $prefix = $options['autocomplete_section'];
        $choices = [];
        foreach ($countries as $code) {
            $choices[Countries::getName($code, (string) $options['locale'])] = $code;
        }
        ksort($choices);

        $builder
            ->add('company', TextType::class, ['label' => 'address.company', 'required' => false, 'attr' => ['autocomplete' => $prefix.' organization']])
            ->add('firstName', TextType::class, ['label' => 'address.first_name', 'required' => true, 'attr' => ['autocomplete' => $prefix.' given-name']])
            ->add('lastName', TextType::class, ['label' => 'address.last_name', 'required' => true, 'attr' => ['autocomplete' => $prefix.' family-name']])
            ->add('street', TextType::class, ['label' => 'address.street', 'required' => true, 'help' => $options['packstation_help'] ? 'address.packstation_help' : null, 'attr' => ['autocomplete' => $prefix.' address-line1']])
            ->add('addition', TextType::class, ['label' => 'address.addition', 'required' => false, 'attr' => ['autocomplete' => $prefix.' address-line2']])
            ->add('postalCode', TextType::class, ['label' => 'address.postal_code', 'required' => true, 'attr' => ['autocomplete' => $prefix.' postal-code', 'inputmode' => 'numeric']])
            ->add('city', TextType::class, ['label' => 'address.city', 'required' => true, 'attr' => ['autocomplete' => $prefix.' address-level2']])
            ->add('countryCode', ChoiceType::class, ['label' => 'address.country', 'choices' => $choices, 'choice_translation_domain' => false, 'attr' => ['autocomplete' => $prefix.' country', 'data-action' => 'change->checkout#refresh']])
            ->add('phone', TelType::class, ['label' => 'address.phone', 'required' => false, 'help' => 'address.phone_help', 'attr' => ['autocomplete' => $prefix.' tel']]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => AddressData::class,
            'countries' => ['DE'],
            'locale' => 'de',
            'autocomplete_section' => 'billing',
            'packstation_help' => false,
        ]);
    }
}
