<?php

declare(strict_types=1);

namespace App\Content\Infrastructure\Translation;

use Doctrine\DBAL\Connection;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\AutowireDecorated;
use Symfony\Component\Translation\Formatter\IntlFormatterInterface;
use Symfony\Component\Translation\MessageCatalogueInterface;
use Symfony\Component\Translation\TranslatorBagInterface;
use Symfony\Contracts\Service\ResetInterface;
use Symfony\Contracts\Translation\LocaleAwareInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Applies the merchant's text overrides (admin → Texts & e-mails) on top of the shipped
 * catalogues. Overrides are cached and invalidated on every change.
 */
#[AsDecorator('translator', priority: 5)]
final class OverridingTranslator implements TranslatorInterface, TranslatorBagInterface, LocaleAwareInterface, ResetInterface
{
    public const string CACHE_KEY = 'symfostore.translation_overrides';

    /** @var array<string, array<string, string>>|null locale => key => message */
    private ?array $overrides = null;

    public function __construct(
        #[AutowireDecorated]
        private readonly TranslatorInterface&TranslatorBagInterface&LocaleAwareInterface $inner,
        private readonly Connection $connection,
        #[Autowire(service: 'cache.app')]
        private readonly CacheItemPoolInterface $cache,
        #[Autowire(service: 'translator.formatter')]
        private readonly IntlFormatterInterface $formatter,
    ) {
    }

    /**
     * @param array<string, mixed> $parameters
     */
    public function trans(?string $id, array $parameters = [], ?string $domain = null, ?string $locale = null): string
    {
        if (null === $id) {
            return '';
        }
        if ((null === $domain || 'messages' === $domain)) {
            $locale ??= $this->inner->getLocale();
            $message = $this->overrides()[$locale][$id] ?? null;
            if (null !== $message) {
                try {
                    return $this->formatter->formatIntl($message, $locale, $parameters);
                } catch (\Throwable) {
                    // invalid ICU syntax in the override – fall back to the shipped text
                }
            }
        }

        return $this->inner->trans($id, $parameters, $domain, $locale);
    }

    public function getCatalogue(?string $locale = null): MessageCatalogueInterface
    {
        return $this->inner->getCatalogue($locale);
    }

    public function getCatalogues(): array
    {
        return $this->inner->getCatalogues();
    }

    public function setLocale(string $locale): void
    {
        $this->inner->setLocale($locale);
    }

    public function getLocale(): string
    {
        return $this->inner->getLocale();
    }

    public function reset(): void
    {
        $this->overrides = null;
    }

    /**
     * @return array<string, array<string, string>>
     */
    private function overrides(): array
    {
        if (null !== $this->overrides) {
            return $this->overrides;
        }
        $item = $this->cache->getItem(self::CACHE_KEY);
        if ($item->isHit()) {
            /** @var array<string, array<string, string>> $cached */
            $cached = $item->get();

            return $this->overrides = $cached;
        }
        $overrides = [];
        try {
            foreach ($this->connection->fetchAllAssociative('SELECT locale, translation_key, message FROM translation_override') as $row) {
                $overrides[(string) $row['locale']][(string) $row['translation_key']] = (string) $row['message'];
            }
        } catch (\Throwable) {
            return $this->overrides = []; // not installed yet
        }
        $this->cache->save($item->set($overrides));

        return $this->overrides = $overrides;
    }
}
