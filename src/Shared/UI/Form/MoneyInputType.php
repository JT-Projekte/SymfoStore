<?php

declare(strict_types=1);

namespace App\Shared\UI\Form;

use App\Shared\Domain\Money;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Exception\TransformationFailedException;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Text input for money amounts ("19,99" or "19.99") without any float conversion.
 * Model data: ?Money.
 *
 * @extends AbstractType<Money|null>
 */
final class MoneyInputType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var string $currency */
        $currency = $options['currency'];

        $builder->addModelTransformer(new CallbackTransformer(
            static fn (?Money $money): string => $money instanceof Money ? str_replace('.', ',', $money->toDecimal()) : '',
            static function (?string $value) use ($currency): ?Money {
                $value = trim((string) $value);
                if ('' === $value) {
                    return null;
                }
                $normalized = str_replace([' ', '€'], '', $value);
                // "1.234,56" → "1234.56"; "1234.56" stays.
                if (str_contains($normalized, ',')) {
                    $normalized = str_replace(['.', ','], ['', '.'], $normalized);
                }
                if (1 !== preg_match('/^-?\d{1,9}(\.\d{1,2})?$/', $normalized)) {
                    $failure = new TransformationFailedException('Invalid amount.');
                    $failure->setInvalidMessage('money.invalid');
                    throw $failure;
                }

                \assert(is_numeric($normalized));

                return Money::of($normalized, $currency);
            },
        ));
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'currency' => 'EUR',
            'invalid_message' => 'money.invalid',
            'attr' => ['inputmode' => 'decimal', 'autocomplete' => 'off'],
        ]);
        $resolver->setAllowedTypes('currency', 'string');
    }

    public function getParent(): string
    {
        return TextType::class;
    }
}
