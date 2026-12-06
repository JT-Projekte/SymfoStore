<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Scheduler;

use App\Inventory\Application\Message\SendStockNotifications;
use App\Marketing\Application\Message\PurgeNewsletterSignups;
use App\Order\Application\Message\CancelUnpaidOrdersMessage;
use App\Seo\Application\Message\GenerateSitemap;
use Symfony\Component\Scheduler\Attribute\AsSchedule;
use Symfony\Component\Scheduler\RecurringMessage;
use Symfony\Component\Scheduler\Schedule;
use Symfony\Component\Scheduler\ScheduleProviderInterface;
use Symfony\Contracts\Cache\CacheInterface;

/**
 * Recurring jobs. Consumed by the worker (`messenger:consume async scheduler_shop`) or,
 * on hosting without a permanent worker, by the per-minute cron job (docs/installation.md).
 */
#[AsSchedule('shop')]
final readonly class ShopSchedule implements ScheduleProviderInterface
{
    public function __construct(private CacheInterface $cache)
    {
    }

    public function getSchedule(): Schedule
    {
        return (new Schedule())
            ->stateful($this->cache)
            ->processOnlyLastMissedRun(true)
            ->add(RecurringMessage::every('1 hour', new CancelUnpaidOrdersMessage()))
            ->add(RecurringMessage::every('1 day', new GenerateSitemap(), from: new \DateTimeImmutable('03:17')))
            ->add(RecurringMessage::every('15 minutes', new SendStockNotifications()))
            ->add(RecurringMessage::every('1 day', new PurgeNewsletterSignups(), from: new \DateTimeImmutable('04:05')));
    }
}
