<?php

declare(strict_types=1);

namespace App\Settings\Application\Demo;

use App\Admin\Domain\AdminRole;
use App\Admin\Domain\AdminUser;
use App\Catalog\Application\CategoryTree;
use App\Catalog\Application\MediaUploader;
use App\Catalog\Application\ProductFiles;
use App\Catalog\Domain\BaseUnit;
use App\Catalog\Domain\Category;
use App\Catalog\Domain\CategoryTranslation;
use App\Catalog\Domain\Manufacturer;
use App\Catalog\Domain\Media;
use App\Catalog\Domain\Product;
use App\Catalog\Domain\ProductTranslation;
use App\Catalog\Domain\ProductType;
use App\Catalog\Domain\ProductVariant;
use App\Catalog\Domain\Property;
use App\Catalog\Domain\PropertyTranslation;
use App\Catalog\Domain\PropertyType;
use App\Catalog\Domain\PropertyValue;
use App\Catalog\Domain\PropertyValueTranslation;
use App\Customer\Domain\Address;
use App\Customer\Domain\Customer;
use App\Inventory\Application\StockManager;
use App\Pricing\Application\PriceManager;
use App\Pricing\Domain\Coupon;
use App\Pricing\Domain\CouponType;
use App\Pricing\Domain\TaxClass;
use App\Settings\Application\ShopDefaults;
use App\Settings\Application\ShopSettingsProvider;
use App\Shared\Application\Pdf\PdfRendererInterface;
use App\Shared\Domain\Money;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\String\Slugger\AsciiSlugger;

/**
 * Loads the demo shop (≈ 50 products, variants, categories, customers).
 * Used by the dev fixtures and by the installer's "demo data" option.
 */
final class DemoDataLoader
{
    public const string ADMIN_EMAIL = 'admin@example.com';
    public const string ADMIN_PASSWORD = 'admin-demo-2026';
    public const string CUSTOMER_EMAIL = 'kunde@example.com';
    public const string CUSTOMER_PASSWORD = 'kunde-demo-2026';

    /** @var array<string, PropertyValue> */
    private array $values = [];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ShopDefaults $defaults,
        private readonly ShopSettingsProvider $settings,
        private readonly MediaUploader $uploader,
        private readonly DemoImageFactory $images,
        private readonly PriceManager $prices,
        private readonly StockManager $stock,
        private readonly CategoryTree $tree,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly ClockInterface $clock,
        private readonly ProductFiles $files,
        private readonly PdfRendererInterface $pdf,
    ) {
    }

    /**
     * @param callable(string): void|null $progress
     */
    public function load(bool $withUsers = true, ?callable $progress = null): void
    {
        $progress ??= static function (string $message): void {};
        $this->defaults->apply();
        $this->configureSettings();

        $progress('Properties');
        $this->createProperties();

        $progress('Categories');
        $categories = $this->createCategories();

        $manufacturers = [];
        foreach (DemoCatalog::MANUFACTURERS as $key => $name) {
            $manufacturers[$key] = new Manufacturer($name, (string) (new AsciiSlugger())->slug($name)->lower());
            $this->em->persist($manufacturers[$key]);
        }

        $taxClasses = [];
        foreach ($this->em->getRepository(TaxClass::class)->findAll() as $taxClass) {
            $taxClasses[$taxClass->getCode()] = $taxClass;
        }

        $currency = $this->settings->currency();
        $products = DemoCatalog::products();
        foreach ($products as $index => $data) {
            $progress(\sprintf('Product %d/%d: %s', $index + 1, \count($products), $data['de']));
            $this->createProduct($data, $categories, $manufacturers, $taxClasses, $currency);
            if (0 === $index % 10) {
                $this->em->flush();
            }
        }
        $this->createCoupons();
        $this->em->flush();
        $this->tree->rebuild();

        if ($withUsers) {
            $progress('Users');
            $this->createUsers();
        }
        $this->em->flush();
    }

    private function configureSettings(): void
    {
        $settings = $this->settings->getForUpdate();
        $settings->shopName = 'SymfoStore Demo';
        $settings->companyName = 'SymfoStore Demo GmbH';
        $settings->street = 'Musterstraße 12';
        $settings->postalCode = '20095';
        $settings->city = 'Hamburg';
        $settings->contactEmail = 'shop@example.com';
        $settings->phone = '+49 40 1234567';
        $settings->vatId = 'DE123456789';
        $settings->managingDirector = 'Erika Mustermann';
        $settings->registerCourt = 'Amtsgericht Hamburg';
        $settings->registerNumber = 'HRB 123456';
        $settings->mailSenderAddress = 'noreply@example.com';
        $settings->mailSenderName = 'SymfoStore Demo';
        $settings->lucidNumber = 'DE1234567890123';
        $settings->taxNumber = '22/123/45678';
        $settings->bankAccountHolder = 'SymfoStore Demo GmbH';
        $settings->iban = 'DE89370400440532013000';
        $settings->bic = 'COBADEFFXXX';
        $settings->bankName = 'Demo Bank';
    }

    private function createCoupons(): void
    {
        foreach ([['WILLKOMMEN10', CouponType::Percent, 1000, null, 'Willkommensrabatt 10 %'], ['VERSANDFREI', CouponType::FreeShipping, 0, 2000, 'Versandkostenfrei ab 20 €'], ['FUENF', CouponType::Fixed, 500, 3000, '5 € ab 30 €']] as [$code, $type, $value, $min, $description]) {
            if (null !== $this->em->getRepository(Coupon::class)->findOneBy(['code' => $code])) {
                continue;
            }
            $coupon = new Coupon($code, $type, $value);
            $coupon->setMinOrderValue($min);
            $coupon->setDescription($description);
            $this->em->persist($coupon);
        }
    }

    private function createProperties(): void
    {
        $definitions = [
            // code, de, en, type, variant option, filterable, position, values
            ['color', 'Farbe', 'Colour', PropertyType::Color, true, true, 1, DemoCatalog::COLORS],
            ['size', 'Größe', 'Size', PropertyType::Text, true, true, 2, array_combine(DemoCatalog::SIZES, array_map(static fn (string $s): array => ['de' => $s, 'en' => $s], DemoCatalog::SIZES))],
            ['pack_size', 'Packungsgröße', 'Pack size', PropertyType::Text, true, false, 3, DemoCatalog::PACK_SIZES],
            ['material', 'Material', 'Material', PropertyType::Text, false, true, 4, DemoCatalog::MATERIALS],
            ['fit', 'Passform', 'Fit', PropertyType::Text, false, true, 5, DemoCatalog::FITS],
            ['format', 'Dateiformat', 'File format', PropertyType::Text, false, true, 6, DemoCatalog::FORMATS],
        ];

        foreach ($definitions as [$code, $de, $en, $type, $variantOption, $filterable, $position, $values]) {
            $property = new Property($code, $type);
            $property->setVariantOption($variantOption);
            $property->setFilterable($filterable);
            $property->setPosition($position);
            $property->addTranslation(new PropertyTranslation('de', $de));
            $property->addTranslation(new PropertyTranslation('en', $en));
            $i = 0;
            foreach ($values as $key => $labels) {
                $value = new PropertyValue($property);
                $value->setPosition($i++);
                $value->addTranslation(new PropertyValueTranslation('de', $labels['de']));
                $value->addTranslation(new PropertyValueTranslation('en', $labels['en']));
                if (isset($labels['hex'])) {
                    $value->setColorHex($labels['hex']);
                }
                $property->addValue($value);
                $this->values[$code.':'.$key] = $value;
            }
            $this->em->persist($property);
        }
    }

    /**
     * @return array<string, Category>
     */
    private function createCategories(): array
    {
        /** @var array<string, Category> $categories */
        $categories = [];
        foreach (DemoCatalog::CATEGORIES as $key => [$de, $en, $slugDe, $slugEn, $parent, $position]) {
            $category = new Category();
            $category->setPosition($position);
            $category->addTranslation(new CategoryTranslation('de', $de, $slugDe));
            $category->addTranslation(new CategoryTranslation('en', $en, $slugEn));
            $category->translation('de')?->setDescription(\sprintf('<p>Entdecken Sie unsere Auswahl in der Kategorie %s.</p>', $de));
            $category->translation('en')?->setDescription(\sprintf('<p>Discover our selection of %s.</p>', mb_strtolower($en)));
            if (null !== $parent) {
                $category->setParent($categories[$parent]);
                $category->setShowInNavigation(true);
            }
            $this->em->persist($category);
            $categories[$key] = $category;
        }

        return $categories;
    }

    /**
     * @param array<string, mixed>        $data
     * @param array<string, Category>     $categories
     * @param array<string, Manufacturer> $manufacturers
     * @param array<string, TaxClass>     $taxClasses
     */
    private function createProduct(array $data, array $categories, array $manufacturers, array $taxClasses, string $currency): void
    {
        $slugger = new AsciiSlugger();
        $type = 'digital' === $data['type'] ? ProductType::Digital : ProductType::Physical;
        $product = new Product($type, $taxClasses[$data['tax']]);
        $product->setFeatured((bool) ($data['featured'] ?? false));
        if (isset($data['manufacturer'])) {
            $product->setManufacturer($manufacturers[$data['manufacturer']]);
        }

        $category = $categories[$data['cat']];
        $product->setMainCategory($category);
        if (null !== $category->getParent()) {
            $product->addCategory($category->getParent());
        }

        foreach (['de', 'en'] as $locale) {
            $name = (string) $data[$locale];
            $translation = new ProductTranslation($locale, $name, (string) $slugger->slug($name, '-', $locale)->lower());
            $translation->setShortDescription('de' === $locale
                ? 'Ein Lieblingsstück aus unserem Sortiment – fair produziert und vielseitig kombinierbar.'
                : 'A favourite from our range – fairly produced and easy to combine.');
            $translation->setDescription(DemoCatalog::description($name, $locale));
            $translation->setMetaDescription('de' === $locale ? $name.' jetzt online kaufen.' : 'Buy '.$name.' online.');
            $product->addTranslation($translation);
        }

        foreach (['material', 'fit', 'format'] as $code) {
            if (isset($data[$code])) {
                $product->addPropertyValue($this->values[$code.':'.$data[$code]]);
            }
        }

        $this->em->persist($product);

        $price = (int) $data['price'];
        $compare = isset($data['compare']) ? (int) $data['compare'] : null;
        $variantStock = (int) $data['stock'];
        $position = 0;

        if (isset($data['colors'])) {
            /** @var list<string> $colors */
            $colors = $data['colors'];
            /** @var list<string> $sizes */
            $sizes = $data['sizes'];
            foreach ($colors as $colorIndex => $color) {
                $media = $this->image((string) $data['shape'], DemoCatalog::COLORS[$color]['hex'], $data['de'].' '.DemoCatalog::COLORS[$color]['de']);
                $product->attachMedia($media, $colorIndex);
                foreach ($sizes as $size) {
                    $variant = new ProductVariant($product, \sprintf('%s-%s-%s', $data['sku'], strtoupper($color), $size));
                    $variant->addOptionValue($this->values['color:'.$color]);
                    $variant->addOptionValue($this->values['size:'.$size]);
                    $variant->setImage($media);
                    $variant->setWeightGrams((int) $data['weight']);
                    $variant->setPosition($position++);
                    $product->addVariant($variant);
                    // XXL is a bit more expensive; XS of the second colour is sold out.
                    $variantPrice = 'XXL' === $size ? $price + 200 : $price;
                    $this->prices->setDefaultPrice($variant, Money::ofMinor($variantPrice, $currency), null !== $compare ? Money::ofMinor($compare + ('XXL' === $size ? 200 : 0), $currency) : null);
                    $this->stock->setStock($variant, 1 === $colorIndex && 'XS' === $size ? 0 : $variantStock, true);
                }
            }

            return;
        }

        $hex = $data['imageHex'] ?? DemoCatalog::COLORS[$data['imageColor'] ?? 'grey']['hex'];
        $product->attachMedia($this->image((string) $data['shape'], (string) $hex, (string) $data['de']));

        if (isset($data['packs']) && \count($data['packs']) > 1) {
            foreach ($data['packs'] as $pack => $packPrice) {
                $variant = new ProductVariant($product, $data['sku'].'-'.strtoupper((string) $pack));
                $variant->addOptionValue($this->values['pack_size:'.$pack]);
                $variant->setWeightGrams(match ((string) $pack) {
                    '250g' => 260, '500g' => 520, '1kg' => 1030, default => 300,
                });
                $variant->setPosition($position++);
                $this->applyBasePrice($variant, (string) $pack);
                $product->addVariant($variant);
                $this->prices->setDefaultPrice($variant, Money::ofMinor((int) $packPrice, $currency));
                $this->stock->setStock($variant, $variantStock, true);
            }

            return;
        }

        $variant = new ProductVariant($product, (string) $data['sku']);
        $variant->setWeightGrams(null !== $data['weight'] ? (int) $data['weight'] : null);
        $variant->setEan('physical' === $data['type'] ? $this->ean((string) $data['sku']) : null);
        if (isset($data['packs'])) {
            $this->applyBasePrice($variant, (string) array_key_first($data['packs']));
        }
        $product->addVariant($variant);
        $this->prices->setDefaultPrice($variant, Money::ofMinor($price, $currency), null !== $compare ? Money::ofMinor($compare, $currency) : null);
        $this->stock->setStock($variant, $variantStock, ProductType::Physical === $type);

        if (ProductType::Digital === $type) {
            $this->attachDownload($product, (string) $data['de'], (string) ($data['format'] ?? 'pdf'));
        }
    }

    /**
     * Base price data (PAngV) from pack sizes like "250g" or "500ml".
     */
    private function applyBasePrice(ProductVariant $variant, string $pack): void
    {
        if (1 === preg_match('/^(\d+)(g|kg|ml|l)$/', $pack, $m)) {
            [$unit, $milli] = match ($m[2]) {
                'g' => [BaseUnit::Kilogram, (int) $m[1]],
                'kg' => [BaseUnit::Kilogram, (int) $m[1] * 1000],
                'ml' => [BaseUnit::Litre, (int) $m[1]],
                default => [BaseUnit::Litre, (int) $m[1] * 1000],
            };
            $variant->setBaseUnit($unit);
            $variant->setContentMilli($milli);
        }
    }

    /**
     * Demo download: a small PDF (e-books) or a ZIP with an image (wallpapers, software).
     */
    private function attachDownload(Product $product, string $name, string $format): void
    {
        if ('zip' === $format && class_exists(\ZipArchive::class)) {
            $tmp = tempnam(sys_get_temp_dir(), 'demo');
            $zip = new \ZipArchive();
            if (false !== $tmp && true === $zip->open($tmp, \ZipArchive::OVERWRITE)) {
                $zip->addFromString('README.txt', $name."\n\nSymfoStore demo download.\n");
                $zip->addFromString('preview.png', $this->images->create('screen', '#2563eb'));
                $zip->close();
                $this->files->attachContents($product, (string) file_get_contents($tmp), $name.'.zip', 'application/zip');
                @unlink($tmp);

                return;
            }
        }

        $pdf = $this->pdf->render('pdf/legal_text.html.twig', [
            'title' => $name,
            'content' => '<p>SymfoStore Demo – Leseprobe / sample chapter.</p><p>Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>',
            'locale' => 'de',
            'shop' => $this->settings->get(),
        ]);
        $this->files->attachContents($product, $pdf, $name.'.pdf', 'application/pdf');
    }

    private function image(string $shape, string $hex, string $alt): Media
    {
        $png = $this->images->create($shape, $hex);

        return $this->uploader->uploadContents($png, (new AsciiSlugger())->slug($alt)->lower().'.png', $alt);
    }

    private function createUsers(): void
    {
        $now = $this->clock->now();
        if (null === $this->em->getRepository(AdminUser::class)->findOneBy(['email' => self::ADMIN_EMAIL])) {
            $admin = new AdminUser(self::ADMIN_EMAIL, 'Demo Admin', [AdminRole::Admin]);
            $admin->setPassword($this->hasher->hashPassword($admin, self::ADMIN_PASSWORD));
            $this->em->persist($admin);
        }

        if (null === $this->em->getRepository(Customer::class)->findOneBy(['email' => self::CUSTOMER_EMAIL])) {
            $customer = new Customer(self::CUSTOMER_EMAIL, 'Max', 'Mustermann');
            $customer->setSalutation('mr');
            $customer->setPassword($this->hasher->hashPassword($customer, self::CUSTOMER_PASSWORD));
            $customer->markVerified($now);
            $address = new Address($customer);
            $address->firstName = 'Max';
            $address->lastName = 'Mustermann';
            $address->street = 'Beispielweg 5';
            $address->postalCode = '10115';
            $address->city = 'Berlin';
            $address->countryCode = 'DE';
            $address->setDefaultBilling(true);
            $address->setDefaultShipping(true);
            $customer->addAddress($address);
            $this->em->persist($customer);
            $customer->releaseEvents();
        }
    }

    /**
     * Deterministic, checksum-valid EAN-13 in the 400–440 (Germany) range.
     */
    private function ean(string $seed): string
    {
        $digits = '40'.str_pad((string) (crc32($seed) % 10_000_000_000), 10, '0', \STR_PAD_LEFT);
        $sum = 0;
        foreach (str_split($digits) as $i => $digit) {
            $sum += (int) $digit * (0 === $i % 2 ? 1 : 3);
        }

        return $digits.((10 - $sum % 10) % 10);
    }
}
