<?php

declare(strict_types=1);

namespace App\Settings\Application;

use App\Settings\Domain\ShopSettings;
use Doctrine\DBAL\Exception;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Public API of the Settings module: read-only access to the ShopSettings singleton.
 * Returns an unsaved default instance before the installer has run.
 */
final class ShopSettingsProvider implements ResetInterface
{
    private ?ShopSettings $settings = null;

    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function get(): ShopSettings
    {
        if ($this->settings instanceof ShopSettings) {
            return $this->settings;
        }

        try {
            $settings = $this->em->find(ShopSettings::class, ShopSettings::SINGLETON_ID);
        } catch (Exception) {
            // Database not installed yet (installer, first boot).
            $settings = null;
        }

        return $this->settings = $settings ?? new ShopSettings();
    }

    /**
     * Returns the managed singleton, creating and persisting it if missing (admin, installer).
     */
    public function getForUpdate(): ShopSettings
    {
        $settings = $this->em->find(ShopSettings::class, ShopSettings::SINGLETON_ID);
        if (null === $settings) {
            $settings = new ShopSettings();
            $this->em->persist($settings);
        }

        return $this->settings = $settings;
    }

    public function currency(): string
    {
        return $this->get()->currency;
    }

    public function reset(): void
    {
        $this->settings = null;
    }
}
