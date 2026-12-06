<?php

declare(strict_types=1);

namespace App\Catalog\UI\Admin\Form;

use App\Catalog\Domain\BaseUnit;
use App\Catalog\Domain\Media;
use App\Catalog\Domain\Product;
use App\Catalog\Domain\ProductVariant;
use App\Catalog\Domain\PropertyValue;
use App\Customer\Domain\CustomerGroup;
use App\Inventory\Application\StockManager;
use App\Inventory\Application\StockQuery;
use App\Pricing\Application\PriceManager;
use App\Pricing\Application\PriceQuery;
use App\Pricing\UI\Admin\Form\AdditionalPriceType;
use App\Settings\Application\ShopSettingsProvider;
use App\Shared\Domain\Money;
use App\Shared\UI\Form\MoneyInputType;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Variant row inside the product form. Price and stock belong to the Pricing and
 * Inventory modules; they are edited here through those modules' public services.
 *
 * @extends AbstractType<ProductVariant>
 */
final class ProductVariantType extends AbstractType
{
    public function __construct(
        private readonly PriceQuery $priceQuery,
        private readonly PriceManager $priceManager,
        private readonly StockQuery $stockQuery,
        private readonly StockManager $stockManager,
        private readonly ShopSettingsProvider $settings,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $currency = $this->settings->currency();

        $builder
            ->add('sku', TextType::class, ['label' => 'admin.field.sku'])
            ->add('optionValues', EntityType::class, [
                'label' => 'admin.field.option_values',
                'class' => PropertyValue::class,
                'multiple' => true,
                'required' => false,
                'by_reference' => false,
                'choice_label' => static fn (PropertyValue $v): string => $v->getProperty()->getName().': '.$v->getValue(),
                'query_builder' => static fn (EntityRepository $r): QueryBuilder => $r->createQueryBuilder('v')
                    ->join('v.property', 'p')
                    ->where('p.variantOption = true')
                    ->orderBy('p.position')->addOrderBy('v.position'),
                'attr' => ['data-ea-widget' => 'ea-autocomplete'],
            ])
            ->add('price', MoneyInputType::class, [
                'label' => 'admin.field.price_gross',
                'mapped' => false,
                'currency' => $currency,
                'constraints' => [new Assert\NotNull(message: 'admin.validation.price_required')],
            ])
            ->add('compareAtPrice', MoneyInputType::class, [
                'label' => 'admin.field.compare_at_price',
                'mapped' => false,
                'required' => false,
                'currency' => $currency,
                'help' => 'admin.help.compare_at_price',
            ])
            ->add('additionalPrices', CollectionType::class, [
                'label' => 'admin.field.additional_prices',
                'help' => 'admin.help.additional_prices',
                'mapped' => false,
                'required' => false,
                'entry_type' => AdditionalPriceType::class,
                'entry_options' => ['label' => false, 'currency' => $currency],
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false,
            ])
            ->add('stock', IntegerType::class, ['label' => 'admin.field.stock', 'mapped' => false, 'required' => false, 'empty_data' => '0'])
            ->add('ean', TextType::class, ['label' => 'admin.field.ean', 'required' => false])
            ->add('weightGrams', IntegerType::class, ['label' => 'admin.field.weight_grams', 'required' => false])
            ->add('baseUnit', EnumType::class, [
                'label' => 'admin.field.base_unit',
                'class' => BaseUnit::class,
                'required' => false,
                'placeholder' => '–',
                'choice_label' => static fn (BaseUnit $u): string => $u->symbol(),
                'choice_translation_domain' => false,
                'help' => 'admin.help.base_price',
            ])
            ->add('contentMilli', IntegerType::class, ['label' => 'admin.field.content_milli', 'required' => false])
            ->add('image', EntityType::class, [
                'label' => 'admin.field.variant_image',
                'class' => Media::class,
                'required' => false,
                'choice_label' => 'originalFilename',
            ])
            ->add('position', IntegerType::class, ['label' => 'admin.field.position', 'empty_data' => '0'])
            ->add('active', CheckboxType::class, ['label' => 'admin.field.active', 'required' => false]);

        $builder->addEventListener(FormEvents::POST_SET_DATA, function (FormEvent $event): void {
            $variant = $event->getData();
            if (!$variant instanceof ProductVariant) {
                $event->getForm()->get('active')->setData(true);

                return;
            }
            $price = $this->priceQuery->defaultPricesForVariants([$variant->getId()])[$variant->getId()->toRfc4122()] ?? null;
            $form = $event->getForm();
            $form->get('price')->setData($price['amount'] ?? null);
            $form->get('compareAtPrice')->setData($price['compareAt'] ?? null);
            $form->get('stock')->setData($this->stockQuery->availableFor($variant->getId()) ?? 0);
            $form->get('additionalPrices')->setData($this->priceManager->additionalPrices($variant));
        });

        $builder->addEventListener(FormEvents::POST_SUBMIT, function (FormEvent $event): void {
            $variant = $event->getData();
            $form = $event->getForm();
            if (!$variant instanceof ProductVariant || !$form->isValid()) {
                return;
            }
            $price = $form->get('price')->getData();
            if ($price instanceof Money) {
                $compareAt = $form->get('compareAtPrice')->getData();
                $this->priceManager->setDefaultPrice($variant, $price, $compareAt instanceof Money ? $compareAt : null);
            }
            /** @var list<array{customerGroup: ?CustomerGroup, minQuantity: int, amount: Money}> $rows */
            $rows = array_values(array_filter((array) $form->get('additionalPrices')->getData(), static fn (mixed $r): bool => \is_array($r) && ($r['amount'] ?? null) instanceof Money));
            $this->priceManager->replaceAdditionalPrices($variant, $rows);
            $stock = $form->get('stock')->getData();
            $this->stockManager->setStock(
                $variant,
                \is_int($stock) ? $stock : 0,
                $variant->getProduct()->getType()->requiresShipping(),
            );
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ProductVariant::class,
            'empty_data' => static function (FormInterface $form): ProductVariant {
                $product = $form->getParent()?->getParent()?->getData();
                if (!$product instanceof Product) {
                    throw new \LogicException('ProductVariantType must be embedded in a product form.');
                }

                return new ProductVariant($product, (string) $form->get('sku')->getData());
            },
        ]);
    }
}
