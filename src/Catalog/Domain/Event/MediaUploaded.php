<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Event;

use App\Shared\Domain\Event\AbstractDomainEvent;

final class MediaUploaded extends AbstractDomainEvent
{
    public function __construct(
        public readonly string $mediaId,
        public readonly string $path,
        public readonly string $mimeType,
    ) {
        parent::__construct();
    }
}
