<?php

declare(strict_types=1);

namespace App\Marketing\Application\Message;

use App\Shared\Application\Message\AsyncMessage;

final readonly class SyncNewsletterSubscriber implements AsyncMessage
{
    public function __construct(public string $subscriberId)
    {
    }
}
