<?php

declare(strict_types=1);

namespace App\Checkout\UI\Storefront\Form;

use App\Checkout\Application\CheckoutData;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * One-page checkout. The "update" button recalculates (no validation); "place" submits
 * the order with full validation.
 *
 * @extends AbstractType<CheckoutData>
 */
final class CheckoutType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $addressOptions = ['countries' => $options['countries'], 'locale' => $options['locale'], 'label' => false];

        if (!$options['logged_in']) {
            $builder->add('email', EmailType::class, ['label' => 'checkout.email', 'help' => 'checkout.email_help', 'attr' => ['autocomplete' => 'email']]);
        }

        $builder
            ->add('billingAddress', AddressType::class, $addressOptions + ['autocomplete_section' => 'billing'])
            ->add('differentShippingAddress', CheckboxType::class, ['label' => 'checkout.different_shipping_address', 'required' => false, 'attr' => ['data-action' => 'change->checkout#refresh']])
            ->add('shippingAddress', AddressType::class, $addressOptions + ['autocomplete_section' => 'shipping', 'packstation_help' => true])
            ->add('shippingMethod', ChoiceType::class, [
                'label' => 'checkout.shipping_method',
                'choices' => $options['shipping_choices'],
                'expanded' => true,
                'choice_translation_domain' => false,
                'placeholder' => false,
                'attr' => ['data-action' => 'change->checkout#refresh'],
            ])
            ->add('paymentMethod', ChoiceType::class, [
                'label' => 'checkout.payment_method',
                'choices' => $options['payment_choices'],
                'expanded' => true,
                'placeholder' => false,
            ])
            ->add('customerNote', TextareaType::class, ['label' => 'checkout.note', 'required' => false, 'attr' => ['rows' => 2, 'maxlength' => 2000]])
            ->add('acceptTerms', CheckboxType::class, ['label' => 'checkout.accept_terms', 'label_html' => true, 'required' => true])
            ->add('update', SubmitType::class, ['label' => 'checkout.update', 'validation_groups' => false, 'attr' => ['class' => 'btn-secondary', 'data-checkout-target' => 'update']])
            ->add('place', SubmitType::class, ['label' => 'checkout.place_order', 'attr' => ['class' => 'btn-primary btn-lg w-full']]);

        if ($options['requires_digital_consent']) {
            $builder->add('digitalConsent', CheckboxType::class, ['label' => 'checkout.digital_consent', 'required' => true]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => CheckoutData::class,
            'countries' => ['DE'],
            'locale' => 'de',
            'logged_in' => false,
            'shipping_choices' => [],
            'payment_choices' => [],
            'requires_digital_consent' => false,
            'validation_groups' => ['Default', 'place'],
        ]);
    }
}
