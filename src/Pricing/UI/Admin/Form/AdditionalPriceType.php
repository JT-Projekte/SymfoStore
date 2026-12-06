<?php

declare(strict_types=1);

namespace App\Pricing\UI\Admin\Form;

use App\Customer\Domain\CustomerGroup;
use App\Shared\UI\Form\MoneyInputType;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * One customer-group and/or tier price row of a variant (array data, saved by PriceManager).
 *
 * @extends AbstractType<array{customerGroup: ?CustomerGroup, minQuantity: int, amount: mixed}>
 */
final class AdditionalPriceType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('customerGroup', EntityType::class, [
                'label' => 'admin.field.customer_group',
                'class' => CustomerGroup::class,
                'required' => false,
                'placeholder' => 'admin.price.all_customers',
            ])
            ->add('minQuantity', IntegerType::class, [
                'label' => 'admin.field.min_quantity',
                'constraints' => [new Assert\NotBlank(), new Assert\Range(min: 1, max: 100000)],
                'empty_data' => '1',
            ])
            ->add('amount', MoneyInputType::class, [
                'label' => 'admin.field.price_gross',
                'currency' => $options['currency'],
                'constraints' => [new Assert\NotNull()],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['currency' => 'EUR', 'data_class' => null]);
    }
}
