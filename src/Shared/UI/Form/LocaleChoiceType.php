<?php

declare(strict_types=1);

namespace App\Shared\UI\Form;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Intl\Locales;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Choice of the enabled shop locales (de, en, …).
 *
 * @extends AbstractType<string>
 */
final class LocaleChoiceType extends AbstractType
{
    /**
     * @param list<string> $enabledLocales
     */
    public function __construct(
        #[Autowire('%kernel.enabled_locales%')]
        private readonly array $enabledLocales,
    ) {
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $choices = [];
        foreach ($this->enabledLocales as $locale) {
            $choices[Locales::getName($locale, 'de')] = $locale;
        }
        $resolver->setDefaults(['choices' => $choices, 'choice_translation_domain' => false]);
    }

    public function getParent(): string
    {
        return ChoiceType::class;
    }
}
