<?php

declare(strict_types=1);

namespace App\Catalog\UI\Admin\Form;

use App\Catalog\Domain\Media;
use App\Catalog\Domain\ProductMedia;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<ProductMedia>
 */
final class ProductMediaType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('media', EntityType::class, [
                'label' => 'admin.field.image',
                'class' => Media::class,
                'choice_label' => 'originalFilename',
                'disabled' => true,
            ])
            ->add('position', IntegerType::class, ['label' => 'admin.field.position']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => ProductMedia::class]);
    }
}
