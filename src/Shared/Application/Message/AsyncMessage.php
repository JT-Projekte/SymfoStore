<?php

declare(strict_types=1);

namespace App\Shared\Application\Message;

/**
 * Marker interface: every message implementing it is routed to the "async" transport
 * (Doctrine by default, Redis optional). Mails, PDFs, image variants, feeds,
 * sitemaps, search indexing and outgoing webhooks are async messages.
 */
interface AsyncMessage
{
}
