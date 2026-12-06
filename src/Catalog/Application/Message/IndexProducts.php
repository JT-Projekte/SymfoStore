<?php

declare(strict_types=1);

namespace App\Catalog\Application\Message;

use App\Shared\Application\Message\AsyncMessage;

final readonly class IndexProducts implements AsyncMessage
{
    /**
     * @param list<string> $productIds RFC 4122
     */
    public function __construct(public array $productIds)
    {
    }
}
