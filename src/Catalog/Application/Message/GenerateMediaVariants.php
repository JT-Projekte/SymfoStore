<?php

declare(strict_types=1);

namespace App\Catalog\Application\Message;

use App\Shared\Application\Message\AsyncMessage;

final readonly class GenerateMediaVariants implements AsyncMessage
{
    public function __construct(public string $path)
    {
    }
}
