<?php

declare(strict_types=1);

namespace App\Shared\Domain;

/**
 * Entities implementing this get createdAt/updatedAt maintained by
 * App\Shared\Infrastructure\Doctrine\TimestampListener.
 */
interface Timestampable
{
    public function touchCreatedAt(\DateTimeImmutable $now): void;

    public function touchUpdatedAt(\DateTimeImmutable $now): void;
}
