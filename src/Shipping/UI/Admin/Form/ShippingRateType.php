<?php

declare(strict_types=1);

namespace App\Shipping\UI\Admin\Form;

use App\Shared\Domain\Money;
use App\Shared\UI\Form\MoneyInputType;
use App\Shipping\Domain\RateBasis;
use App\Shipping\Domain\ShippingRate;
use App\Shipping\Domain\ShippingZone;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<ShippingRate>
 */
final class ShippingRateType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('zone', EntityType::class, ['label' => 'admin.field.zone', 'class' => ShippingZone::class])
            ->add('basis', EnumType::class, [
                'label' => 'admin.field.rate_basis',
                'class' => RateBasis::class,
                'choice_label' => static fn (RateBasis $b): string => 'admin.rate_basis.'.$b->value,
            ])
            ->add('upTo', IntegerType::class, ['label' => 'admin.field.up_to', 'required' => false, 'help' => 'admin.help.up_to'])
            ->add('price', MoneyInputType::class, ['label' => 'admin.field.price_gross', 'currency' => 'EUR']);

        // The entity stores minor units; the form works with Money.
        $builder->get('price')->addModelTransformer(new CallbackTransformer(
            static fn (?int $minor): ?Money => null === $minor ? null : Money::ofMinor($minor, 'EUR'),
            static fn (?Money $money): int => $money?->amount() ?? 0,
        ));
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => ShippingRate::class, 'empty_data' => static fn (): ShippingRate => new ShippingRate()]);
    }
}
