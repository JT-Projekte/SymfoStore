<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Doctrine;

use App\Shared\Domain\SoftDeletable;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query\Filter\SQLFilter;

/**
 * Hides soft-deleted rows. Enabled by default; the admin disables it where
 * deleted records must stay visible (e.g. order history).
 */
final class SoftDeleteFilter extends SQLFilter
{
    public const string NAME = 'soft_delete';

    public function addFilterConstraint(ClassMetadata $targetEntity, string $targetTableAlias): string
    {
        if (!$targetEntity->reflClass?->implementsInterface(SoftDeletable::class)) {
            return '';
        }

        return \sprintf('%s.deleted_at IS NULL', $targetTableAlias);
    }
}
