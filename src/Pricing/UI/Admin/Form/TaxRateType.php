<?php

declare(strict_types=1);

namespace App\Pricing\UI\Admin\Form;

use App\Pricing\Domain\TaxRate;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CountryType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @extends AbstractType<TaxRate>
 */
final class TaxRateType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('countryCode', CountryType::class, ['label' => 'admin.field.country', 'preferred_choices' => ['DE', 'AT', 'CH']])
            ->add('ratePercent', TextType::class, [
                'label' => 'admin.field.rate_percent',
                'constraints' => [new Assert\Regex('/^\d{1,3}(?:[.,]\d{1,2})?$/')],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => TaxRate::class, 'empty_data' => static fn (): TaxRate => new TaxRate()]);
    }
}
