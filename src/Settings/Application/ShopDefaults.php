<?php

declare(strict_types=1);

namespace App\Settings\Application;

use App\Content\Application\DefaultLegalTexts;
use App\Customer\Domain\CustomerGroup;
use App\Payment\Domain\PaymentMethod;
use App\Pricing\Domain\TaxClass;
use App\Pricing\Domain\TaxRate;
use App\Shipping\Domain\Carrier;
use App\Shipping\Domain\RateBasis;
use App\Shipping\Domain\ShippingMethod;
use App\Shipping\Domain\ShippingMethodTranslation;
use App\Shipping\Domain\ShippingRate;
use App\Shipping\Domain\ShippingZone;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Installs the defaults every German shop needs: settings singleton, tax classes
 * (19 %, 7 %, 0 %), customer groups, shipping zones/methods (DHL), payment methods
 * and starter legal texts. Idempotent – existing records are never changed.
 */
final readonly class ShopDefaults
{
    public const array EU_COUNTRIES = ['AT', 'BE', 'BG', 'CY', 'CZ', 'DK', 'EE', 'ES', 'FI', 'FR', 'GR', 'HR', 'HU', 'IE', 'IT', 'LT', 'LU', 'LV', 'MT', 'NL', 'PL', 'PT', 'RO', 'SE', 'SI', 'SK'];

    public function __construct(
        private EntityManagerInterface $em,
        private ShopSettingsProvider $settings,
        private DefaultLegalTexts $legalTexts,
    ) {
    }

    public function apply(bool $smallBusiness = false): void
    {
        $settings = $this->settings->getForUpdate();
        $settings->smallBusiness = $smallBusiness;

        $taxClasses = $this->em->getRepository(TaxClass::class);
        foreach ([['standard', 'Regelsteuersatz', 1900, true], ['reduced', 'Ermäßigter Steuersatz', 700, false], ['zero', 'Steuerfrei', 0, false]] as [$code, $name, $rate, $default]) {
            if (null !== $taxClasses->findOneBy(['code' => $code])) {
                continue;
            }
            $taxClass = new TaxClass($code, $name);
            $taxClass->setIsDefault($default);
            $taxClass->addRate(new TaxRate('DE', $rate));
            $this->em->persist($taxClass);
        }

        $groups = $this->em->getRepository(CustomerGroup::class);
        foreach ([['default', 'Endkunden', false], ['b2b', 'Geschäftskunden', true]] as [$code, $name, $net]) {
            if (null === $groups->findOneBy(['code' => $code])) {
                $this->em->persist(new CustomerGroup($code, $name, $net));
            }
        }

        $this->installShipping();
        $this->installPaymentMethods();
        $this->em->flush();
        // Needs the persisted shipping zones of a fresh installation.
        $this->installPickup();
        $this->em->flush();
        $this->legalTexts->install();
        $this->em->flush();
    }

    private function installShipping(): void
    {
        if (null !== $this->em->getRepository(ShippingMethod::class)->findOneBy([])) {
            return;
        }

        $germany = new ShippingZone('Deutschland', ['DE']);
        $germany->setPosition(1);
        $eu = new ShippingZone('EU', self::EU_COUNTRIES);
        $eu->setPosition(2);
        $this->em->persist($germany);
        $this->em->persist($eu);

        $dhl = new ShippingMethod('dhl');
        $dhl->setCarrier(Carrier::Dhl);
        $dhl->setPosition(1);
        $dhl->setSupportsPackstation(true);
        $dhl->setFreeShippingThreshold(5000);
        $dhl->addTranslation(new ShippingMethodTranslation('de', 'DHL Paket', 'Lieferzeit 1–3 Werktage'));
        $dhl->addTranslation(new ShippingMethodTranslation('en', 'DHL parcel', 'Delivery in 1–3 business days'));
        foreach ([[$germany, 2000, 490], [$germany, 10000, 690], [$germany, 31500, 990], [$eu, 5000, 1490], [$eu, 31500, 2490]] as [$zone, $upTo, $price]) {
            $dhl->addRate(new ShippingRate($zone, $price, $upTo, RateBasis::Weight));
        }
        $this->em->persist($dhl);

        $express = new ShippingMethod('express');
        $express->setCarrier(Carrier::Dhl);
        $express->setPosition(2);
        $express->addTranslation(new ShippingMethodTranslation('de', 'Express', 'Zustellung am nächsten Werktag bei Bestellung bis 13 Uhr'));
        $express->addTranslation(new ShippingMethodTranslation('en', 'Express', 'Next business day for orders placed by 1 pm'));
        $express->addRate(new ShippingRate($germany, 1290, 31500, RateBasis::Weight));
        $this->em->persist($express);
    }

    /**
     * "Abholung im Laden" – inactive until the merchant enables it (also added to existing shops).
     */
    private function installPickup(): void
    {
        if (null !== $this->em->getRepository(ShippingMethod::class)->findOneBy(['code' => 'pickup'])) {
            return;
        }
        $germany = $this->em->getRepository(ShippingZone::class)->findOneBy(['name' => 'Deutschland']);
        $pickup = new ShippingMethod('pickup');
        $pickup->setCarrier(Carrier::Pickup);
        $pickup->setPosition(9);
        $pickup->setActive(false);
        $pickup->addTranslation(new ShippingMethodTranslation('de', 'Abholung im Laden', 'Kostenlos – wir benachrichtigen Sie, sobald Ihre Bestellung abholbereit ist.'));
        $pickup->addTranslation(new ShippingMethodTranslation('en', 'Collect in store', 'Free – we notify you as soon as your order is ready for collection.'));
        if ($germany instanceof ShippingZone) {
            $pickup->addRate(new ShippingRate($germany, 0, null, RateBasis::Weight));
        }
        $this->em->persist($pickup);
    }

    private function installPaymentMethods(): void
    {
        $repository = $this->em->getRepository(PaymentMethod::class);
        foreach ([['stripe', 'stripe', 1], ['paypal', 'paypal', 2], ['prepayment', 'prepayment', 3], ['test', 'test', 9]] as [$code, $gateway, $position]) {
            if (null === $repository->findOneBy(['code' => $code])) {
                $method = new PaymentMethod($code, $gateway);
                $method->setPosition($position);
                $this->em->persist($method);
            }
        }
    }
}
