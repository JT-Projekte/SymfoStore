<?php

declare(strict_types=1);

namespace App\Pricing\Application;

use App\Shared\Domain\Money;
use Doctrine\DBAL\Connection;
use Psr\Clock\ClockInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Lowest default price of the last 30 days (§ 11 PAngV). It must be shown next to every
 * price reduction (compare-at price). The price valid at the start of the window counts too.
 */
final readonly class LowestPriceQuery
{
    public const int DAYS = 30;

    public function __construct(
        private Connection $connection,
        private ClockInterface $clock,
    ) {
    }

    public function lowestPrice(Uuid $variantId, string $currency): ?Money
    {
        $now = $this->clock->now();
        $windowStart = $now->modify(\sprintf('-%d days', self::DAYS));

        /** @var int|string|null $inWindow */
        $inWindow = $this->connection->fetchOne(
            'SELECT MIN(price_amount) FROM price_history WHERE variant_id = :v AND price_currency = :c AND valid_from > :start AND valid_from <= :now',
            ['v' => $variantId->toBinary(), 'c' => $currency, 'start' => $windowStart->format('Y-m-d H:i:s'), 'now' => $now->format('Y-m-d H:i:s')],
        );
        /** @var int|string|false $atStart */
        $atStart = $this->connection->fetchOne(
            'SELECT price_amount FROM price_history WHERE variant_id = :v AND price_currency = :c AND valid_from <= :start ORDER BY valid_from DESC LIMIT 1',
            ['v' => $variantId->toBinary(), 'c' => $currency, 'start' => $windowStart->format('Y-m-d H:i:s')],
        );

        $candidates = array_filter([null === $inWindow ? null : (int) $inWindow, false === $atStart ? null : (int) $atStart], static fn (?int $v): bool => null !== $v);

        return [] === $candidates ? null : Money::ofMinor(min($candidates), $currency);
    }
}
