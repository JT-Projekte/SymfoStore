<?php

declare(strict_types=1);

namespace App\Settings\Domain;

use App\Shared\Domain\Timestampable;
use App\Shared\Domain\TimestampableTrait;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Singleton row (id = 1) holding all merchant-editable shop configuration.
 * Infrastructure (database, mailer, redis) stays in .env.local.
 */
#[ORM\Entity]
#[ORM\Table(name: 'shop_settings')]
class ShopSettings implements Timestampable
{
    use TimestampableTrait;

    public const int SINGLETON_ID = 1;

    #[ORM\Id]
    #[ORM\Column(type: 'smallint')]
    private int $id = self::SINGLETON_ID;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 120)]
    public string $shopName = 'SymfoStore';

    #[ORM\Column(length: 160)]
    #[Assert\NotBlank]
    public string $companyName = 'SymfoStore Demo GmbH';

    #[ORM\Column(length: 160)]
    public string $street = 'Musterstraße 1';

    #[ORM\Column(length: 20)]
    public string $postalCode = '10115';

    #[ORM\Column(length: 100)]
    public string $city = 'Berlin';

    #[ORM\Column(length: 2)]
    #[Assert\Country]
    public string $countryCode = 'DE';

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank]
    #[Assert\Email]
    public string $contactEmail = 'shop@example.com';

    #[ORM\Column(length: 50, nullable: true)]
    public ?string $phone = null;

    #[ORM\Column(length: 30, nullable: true)]
    public ?string $vatId = null;

    #[ORM\Column(length: 30, nullable: true)]
    public ?string $taxNumber = null;

    #[ORM\Column(length: 160, nullable: true)]
    public ?string $managingDirector = null;

    #[ORM\Column(length: 120, nullable: true)]
    public ?string $registerCourt = null;

    #[ORM\Column(length: 50, nullable: true)]
    public ?string $registerNumber = null;

    /** Kleinunternehmerregelung (§ 19 UStG): no VAT is charged or shown on invoices. */
    #[ORM\Column]
    public bool $smallBusiness = false;

    #[ORM\Column(length: 3)]
    #[Assert\Currency]
    public string $currency = 'EUR';

    #[ORM\Column(length: 5)]
    public string $defaultLocale = 'de';

    /** @var list<string> */
    #[ORM\Column(type: 'json')]
    public array $enabledLocales = ['de', 'en'];

    #[ORM\Column(length: 255, nullable: true)]
    public ?string $logoPath = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank]
    public string $mailSenderName = 'SymfoStore';

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank]
    #[Assert\Email]
    public string $mailSenderAddress = 'noreply@example.com';

    /** Verpackungsgesetz: LUCID registration number (display only). */
    #[ORM\Column(length: 40, nullable: true)]
    public ?string $lucidNumber = null;

    /** Show gross prices (B2C) – when false, net prices are shown with a "zzgl. MwSt." hint. */
    #[ORM\Column]
    public bool $displayGrossPrices = true;

    #[ORM\Column(type: 'smallint')]
    #[Assert\Range(min: 1, max: 100)]
    public int $productsPerPage = 24;

    /** Minimum order value (gross, minor units); null = none. */
    #[ORM\Column(type: 'integer', nullable: true)]
    #[Assert\PositiveOrZero]
    public ?int $minimumOrderValue = null;

    /** Unpaid prepayment orders are cancelled after this many days. */
    #[ORM\Column(type: 'smallint', options: ['default' => 7])]
    #[Assert\Range(min: 1, max: 60)]
    public int $unpaidOrderCancelDays = 7;

    #[ORM\Column(length: 120, nullable: true)]
    public ?string $bankAccountHolder = null;

    #[ORM\Column(length: 34, nullable: true)]
    #[Assert\Iban]
    public ?string $iban = null;

    #[ORM\Column(length: 11, nullable: true)]
    #[Assert\Bic]
    public ?string $bic = null;

    #[ORM\Column(length: 120, nullable: true)]
    public ?string $bankName = null;

    /** Meta title template for products; placeholders {name}, {shop}, {manufacturer}, {category}. */
    #[ORM\Column(length: 160, options: ['default' => '{name} kaufen | {shop}'])]
    #[Assert\NotBlank]
    public string $productTitleTemplate = '{name} kaufen | {shop}';

    /** Meta description template for products; placeholders as above plus {short}. */
    #[ORM\Column(length: 320, options: ['default' => '{name} jetzt bei {shop} bestellen. {short}'])]
    #[Assert\NotBlank]
    public string $productDescriptionTemplate = '{name} jetzt bei {shop} bestellen. {short}';

    #[ORM\Column(length: 160, options: ['default' => '{name} | {shop}'])]
    #[Assert\NotBlank]
    public string $categoryTitleTemplate = '{name} | {shop}';

    /** Default delivery time of physical goods in working days (PAngV/§ 312d BGB info). */
    #[ORM\Column(type: 'smallint', options: ['default' => 1])]
    #[Assert\Range(min: 0, max: 120)]
    public int $deliveryDaysMin = 1;

    #[ORM\Column(type: 'smallint', options: ['default' => 3])]
    #[Assert\Range(min: 0, max: 120)]
    public int $deliveryDaysMax = 3;

    /** Downloads per purchased digital item; 0 = unlimited. */
    #[ORM\Column(type: 'smallint', options: ['default' => 10])]
    #[Assert\Range(min: 0, max: 1000)]
    public int $downloadLimit = 10;

    /** Validity of download links sent by mail, in days. */
    #[ORM\Column(type: 'smallint', options: ['default' => 30])]
    #[Assert\Range(min: 1, max: 365)]
    public int $downloadLinkDays = 30;

    /** Send invoices as ZUGFeRD/Factur-X PDF (PDF/A-3 with EN 16931 XML) instead of a plain PDF. */
    #[ORM\Column(options: ['default' => false])]
    public bool $einvoiceZugferd = false;

    /** Content of /robots.txt; empty = built-in default. */
    #[ORM\Column(type: 'text', nullable: true)]
    public ?string $robotsTxt = null;

    public function getId(): int
    {
        return $this->id;
    }

    public function fullAddress(): string
    {
        return \sprintf('%s, %s %s', $this->street, $this->postalCode, $this->city);
    }
}
