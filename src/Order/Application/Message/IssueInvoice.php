<?php

declare(strict_types=1);

namespace App\Order\Application\Message;

use App\Shared\Application\Message\AsyncMessage;

final readonly class IssueInvoice implements AsyncMessage
{
    public function __construct(public string $orderId)
    {
    }
}
