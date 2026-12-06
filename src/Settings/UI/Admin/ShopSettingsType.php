<?php

declare(strict_types=1);

namespace App\Settings\UI\Admin;

use App\Settings\Domain\ShopSettings;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CountryType;
use Symfony\Component\Form\Extension\Core\Type\CurrencyType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<ShopSettings>
 */
final class ShopSettingsType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $optional = ['required' => false];
        $builder
            ->add('shopName', TextType::class, ['label' => 'admin.settings.shop_name'])
            ->add('companyName', TextType::class, ['label' => 'admin.settings.company_name'])
            ->add('street', TextType::class, ['label' => 'admin.settings.street'])
            ->add('postalCode', TextType::class, ['label' => 'admin.settings.postal_code'])
            ->add('city', TextType::class, ['label' => 'admin.settings.city'])
            ->add('countryCode', CountryType::class, ['label' => 'admin.settings.country'])
            ->add('contactEmail', EmailType::class, ['label' => 'admin.settings.contact_email'])
            ->add('phone', TextType::class, ['label' => 'admin.settings.phone'] + $optional)
            ->add('vatId', TextType::class, ['label' => 'admin.settings.vat_id'] + $optional)
            ->add('taxNumber', TextType::class, ['label' => 'admin.settings.tax_number'] + $optional)
            ->add('managingDirector', TextType::class, ['label' => 'admin.settings.managing_director'] + $optional)
            ->add('registerCourt', TextType::class, ['label' => 'admin.settings.register_court'] + $optional)
            ->add('registerNumber', TextType::class, ['label' => 'admin.settings.register_number'] + $optional)
            ->add('smallBusiness', CheckboxType::class, ['label' => 'admin.settings.small_business', 'help' => 'admin.settings.small_business_help'] + $optional)
            ->add('displayGrossPrices', CheckboxType::class, ['label' => 'admin.settings.display_gross_prices'] + $optional)
            ->add('currency', CurrencyType::class, ['label' => 'admin.settings.currency', 'preferred_choices' => ['EUR', 'CHF']])
            ->add('defaultLocale', ChoiceType::class, ['label' => 'admin.settings.default_locale', 'choices' => ['Deutsch' => 'de', 'English' => 'en']])
            ->add('enabledLocales', ChoiceType::class, ['label' => 'admin.settings.enabled_locales', 'choices' => ['Deutsch' => 'de', 'English' => 'en'], 'multiple' => true, 'expanded' => true])
            ->add('mailSenderName', TextType::class, ['label' => 'admin.settings.mail_sender_name'])
            ->add('mailSenderAddress', EmailType::class, ['label' => 'admin.settings.mail_sender_address'])
            ->add('lucidNumber', TextType::class, ['label' => 'admin.settings.lucid_number', 'help' => 'admin.settings.lucid_number_help'] + $optional)
            ->add('productsPerPage', IntegerType::class, ['label' => 'admin.settings.products_per_page'])
            ->add('minimumOrderValue', IntegerType::class, ['label' => 'admin.settings.minimum_order_value', 'help' => 'admin.help.minor_units'] + $optional)
            ->add('unpaidOrderCancelDays', IntegerType::class, ['label' => 'admin.settings.unpaid_order_cancel_days'])
            ->add('bankAccountHolder', TextType::class, ['label' => 'admin.settings.bank_account_holder'] + $optional)
            ->add('iban', TextType::class, ['label' => 'admin.settings.iban'] + $optional)
            ->add('bic', TextType::class, ['label' => 'admin.settings.bic'] + $optional)
            ->add('bankName', TextType::class, ['label' => 'admin.settings.bank_name'] + $optional)
            ->add('deliveryDaysMin', IntegerType::class, ['label' => 'admin.settings.delivery_days_min'])
            ->add('deliveryDaysMax', IntegerType::class, ['label' => 'admin.settings.delivery_days_max', 'help' => 'admin.settings.delivery_days_help'])
            ->add('einvoiceZugferd', CheckboxType::class, ['label' => 'admin.settings.einvoice_zugferd', 'help' => 'admin.settings.einvoice_zugferd_help'] + $optional)
            ->add('downloadLimit', IntegerType::class, ['label' => 'admin.settings.download_limit', 'help' => 'admin.settings.download_limit_help'])
            ->add('downloadLinkDays', IntegerType::class, ['label' => 'admin.settings.download_link_days'])
            ->add('productTitleTemplate', TextType::class, ['label' => 'admin.settings.product_title_template', 'help' => 'admin.settings.template_help'])
            ->add('productDescriptionTemplate', TextType::class, ['label' => 'admin.settings.product_description_template', 'help' => 'admin.settings.template_help'])
            ->add('categoryTitleTemplate', TextType::class, ['label' => 'admin.settings.category_title_template', 'help' => 'admin.settings.template_help'])
            ->add('robotsTxt', TextareaType::class, ['label' => 'admin.settings.robots_txt', 'help' => 'admin.settings.robots_txt_help', 'attr' => ['rows' => 8]] + $optional);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => ShopSettings::class]);
    }
}
