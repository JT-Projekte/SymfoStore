<?php

declare(strict_types=1);

namespace App\Content\Infrastructure\Translation;

use App\Content\Domain\TranslationOverride;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Events;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsEntityListener(event: Events::postPersist, entity: TranslationOverride::class)]
#[AsEntityListener(event: Events::postUpdate, entity: TranslationOverride::class)]
#[AsEntityListener(event: Events::postRemove, entity: TranslationOverride::class)]
final readonly class TranslationOverrideCacheListener
{
    public function __construct(
        #[Autowire(service: 'cache.app')]
        private CacheItemPoolInterface $cache,
        private OverridingTranslator $translator,
    ) {
    }

    public function __invoke(): void
    {
        $this->cache->deleteItem(OverridingTranslator::CACHE_KEY);
        $this->translator->reset();
    }
}
