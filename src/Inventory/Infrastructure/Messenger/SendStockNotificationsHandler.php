<?php

declare(strict_types=1);

namespace App\Inventory\Infrastructure\Messenger;

use App\Inventory\Application\Message\SendStockNotifications;
use App\Inventory\Application\StockNotifications;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class SendStockNotificationsHandler
{
    public function __construct(private StockNotifications $notifications)
    {
    }

    public function __invoke(SendStockNotifications $message): void
    {
        $this->notifications->sendDue();
    }
}
