<?php

declare(strict_types=1);

namespace App\Marketing\Infrastructure\Messenger;

use App\Marketing\Application\Message\PurgeNewsletterSignups;
use App\Marketing\Application\Newsletter;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class PurgeNewsletterSignupsHandler
{
    public function __construct(private Newsletter $newsletter)
    {
    }

    public function __invoke(PurgeNewsletterSignups $message): void
    {
        $this->newsletter->purgeUnconfirmed();
    }
}
