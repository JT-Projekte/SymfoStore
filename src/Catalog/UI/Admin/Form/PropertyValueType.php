<?php

declare(strict_types=1);

namespace App\Catalog\UI\Admin\Form;

use App\Catalog\Domain\Property;
use App\Catalog\Domain\PropertyValue;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<PropertyValue>
 */
final class PropertyValueType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('translations', CollectionType::class, [
                'label' => 'admin.field.translations',
                'entry_type' => PropertyValueTranslationType::class,
                'entry_options' => ['label' => false],
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false,
            ])
            ->add('colorHex', TextType::class, ['label' => 'admin.field.color', 'required' => false, 'attr' => ['placeholder' => '#1f2937']])
            ->add('position', IntegerType::class, ['label' => 'admin.field.position']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => PropertyValue::class,
            'empty_data' => static function (FormInterface $form): PropertyValue {
                $property = $form->getParent()?->getParent()?->getData();
                if (!$property instanceof Property) {
                    throw new \LogicException('PropertyValueType must be embedded in a property form.');
                }

                return new PropertyValue($property);
            },
        ]);
    }
}
