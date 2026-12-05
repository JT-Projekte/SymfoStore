<?php

declare(strict_types=1);

namespace App\Order\Application;

use App\Order\Domain\NumberSequence;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;

/**
 * Draws gapless numbers. Must run inside the transaction that persists the numbered document:
 * the sequence row stays locked until commit, and a rollback also rolls back the counter.
 */
final readonly class NumberGenerator
{
    private const array DEFAULTS = [
        NumberSequence::ORDER => ['', 10001, 0],
        NumberSequence::INVOICE => ['RE-{Y}-', 1, 5],
        NumberSequence::CREDIT_NOTE => ['GS-{Y}-', 1, 5],
    ];

    public function __construct(
        private EntityManagerInterface $em,
        private ClockInterface $clock,
    ) {
    }

    public function next(string $sequence): string
    {
        if (!$this->em->getConnection()->isTransactionActive()) {
            throw new \LogicException('Numbers must be drawn inside a transaction.');
        }

        $entity = $this->em->find(NumberSequence::class, $sequence, LockMode::PESSIMISTIC_WRITE);
        if (!$entity instanceof NumberSequence) {
            [$prefix, $start, $padding] = self::DEFAULTS[$sequence] ?? throw new \InvalidArgumentException(\sprintf('Unknown sequence "%s".', $sequence));
            $entity = new NumberSequence($sequence, $prefix, $start, $padding);
            $this->em->persist($entity);
            $this->em->flush();
            $this->em->lock($entity, LockMode::PESSIMISTIC_WRITE);
        }

        return $entity->draw($this->clock->now());
    }
}
