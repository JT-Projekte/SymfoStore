<?php

declare(strict_types=1);

namespace App\Settings\Application;

use App\Customer\Domain\CustomerGroup;
use App\Pricing\Domain\TaxClass;
use App\Pricing\Domain\TaxRate;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Installs the German defaults every shop needs: settings singleton, tax classes
 * (19 %, 7 %, 0 %) and the default customer groups. Idempotent.
 */
final readonly class ShopDefaults
{
    public function __construct(
        private EntityManagerInterface $em,
        private ShopSettingsProvider $settings,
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

        $this->em->flush();
    }
}
