<?php

declare(strict_types=1);

namespace App\Order\Infrastructure\Messenger;

use App\Order\Application\CancelUnpaidOrders;
use App\Order\Application\Message\CancelUnpaidOrdersMessage;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class CancelUnpaidOrdersHandler
{
    public function __construct(private CancelUnpaidOrders $service)
    {
    }

    public function __invoke(CancelUnpaidOrdersMessage $message): void
    {
        $this->service->run();
    }
}
