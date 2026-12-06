<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\Search;

use App\Catalog\Application\Message\IndexProducts;
use App\Catalog\Domain\Product;
use App\Catalog\Domain\ProductTranslation;
use App\Catalog\Domain\ProductVariant;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Events;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Re-indexes changed products asynchronously (only when Meilisearch is configured).
 */
#[AsDoctrineListener(event: Events::onFlush)]
#[AsDoctrineListener(event: Events::postFlush)]
final class SearchIndexListener implements ResetInterface
{
    /** @var array<string, true> */
    private array $pending = [];

    public function __construct(
        private readonly MeilisearchClient $client,
        private readonly MessageBusInterface $bus,
    ) {
    }

    public function onFlush(OnFlushEventArgs $args): void
    {
        if (!$this->client->isEnabled()) {
            return;
        }
        $uow = $args->getObjectManager()->getUnitOfWork();
        foreach ([...$uow->getScheduledEntityInsertions(), ...$uow->getScheduledEntityUpdates(), ...$uow->getScheduledEntityDeletions()] as $entity) {
            $product = match (true) {
                $entity instanceof Product => $entity,
                $entity instanceof ProductTranslation => $entity->getProduct(),
                $entity instanceof ProductVariant => $entity->getProduct(),
                default => null,
            };
            if ($product instanceof Product) {
                $this->pending[$product->getId()->toRfc4122()] = true;
            }
        }
    }

    public function postFlush(PostFlushEventArgs $args): void
    {
        if ([] === $this->pending) {
            return;
        }
        $ids = array_keys($this->pending);
        $this->pending = [];
        $this->bus->dispatch(new IndexProducts($ids));
    }

    public function reset(): void
    {
        $this->pending = [];
    }
}
