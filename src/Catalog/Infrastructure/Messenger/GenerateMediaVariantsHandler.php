<?php

declare(strict_types=1);

namespace App\Catalog\Infrastructure\Messenger;

use App\Catalog\Application\Message\GenerateMediaVariants;
use App\Catalog\Domain\Event\MediaUploaded;
use Liip\ImagineBundle\Service\FilterService;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Pre-generates all responsive WebP variants of an uploaded image in the background.
 * If the worker has not run yet, LiipImagine generates a variant lazily on first request.
 */
#[AsMessageHandler]
final readonly class GenerateMediaVariantsHandler
{
    public const array FILTERS = ['thumb', 'card', 'card_2x', 'detail', 'detail_2x'];

    public function __construct(
        private FilterService $filterService,
        private MessageBusInterface $bus,
        private LoggerInterface $logger,
    ) {
    }

    #[AsEventListener]
    public function onMediaUploaded(MediaUploaded $event): void
    {
        if (str_starts_with($event->mimeType, 'image/') && 'image/gif' !== $event->mimeType) {
            $this->bus->dispatch(new GenerateMediaVariants($event->path));
        }
    }

    public function __invoke(GenerateMediaVariants $message): void
    {
        foreach (self::FILTERS as $filter) {
            try {
                $this->filterService->warmUpCache($message->path, $filter);
            } catch (\Throwable $e) {
                $this->logger->warning('Could not generate image variant.', ['path' => $message->path, 'filter' => $filter, 'exception' => $e]);
            }
        }
    }
}
