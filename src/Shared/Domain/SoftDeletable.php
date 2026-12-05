<?php

declare(strict_types=1);

namespace App\Shared\Domain;

/**
 * Soft-deleted rows are hidden by the "soft_delete" Doctrine SQL filter.
 * Hard deletion only happens through the GDPR erasure process.
 */
interface SoftDeletable
{
    public function softDelete(\DateTimeImmutable $now): void;

    public function restore(): void;

    public function isDeleted(): bool;
}
