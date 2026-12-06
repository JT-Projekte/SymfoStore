<?php

declare(strict_types=1);

namespace App\Admin\Infrastructure\Audit;

use App\Admin\Domain\AdminUser;
use App\Admin\Domain\AuditLogEntry;
use App\Seo\Domain\NotFoundLog;
use App\Shared\Domain\Money;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Events;
use Doctrine\ORM\PersistentCollection;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Uid\AbstractUid;

/**
 * Records every insert/update/delete made by a logged-in back-office user (also via
 * CLI tools that log in programmatically). Secrets are masked, nothing is logged for
 * storefront customers or the system (webhooks, worker).
 */
#[AsDoctrineListener(event: Events::onFlush)]
final readonly class AuditLogger
{
    private const array SECRET_FIELDS = ['password', 'totpSecret', 'backupCodes', 'token', 'secret', 'apiKey', 'credentials'];
    private const array IGNORED = [AuditLogEntry::class, NotFoundLog::class];
    private const array IGNORED_FIELDS = ['updatedAt', 'createdAt'];

    public function __construct(
        private Security $security,
        private ClockInterface $clock,
    ) {
    }

    public function onFlush(OnFlushEventArgs $args): void
    {
        $user = $this->security->getUser();
        if (!$user instanceof AdminUser) {
            return;
        }
        $em = $args->getObjectManager();
        $uow = $em->getUnitOfWork();
        $now = $this->clock->now();
        $entries = [];

        foreach ($uow->getScheduledEntityInsertions() as $entity) {
            $entries[] = $this->entry($em, $user, AuditLogEntry::CREATE, $entity, $this->changes($uow->getEntityChangeSet($entity), true), $now);
        }
        foreach ($uow->getScheduledEntityUpdates() as $entity) {
            $changes = $this->changes($uow->getEntityChangeSet($entity), false);
            if ([] !== $changes) {
                $entries[] = $this->entry($em, $user, AuditLogEntry::UPDATE, $entity, $changes, $now);
            }
        }
        foreach ($uow->getScheduledEntityDeletions() as $entity) {
            $entries[] = $this->entry($em, $user, AuditLogEntry::DELETE, $entity, [], $now);
        }
        // Collection changes (e.g. categories of a product) on otherwise unchanged entities.
        foreach ($uow->getScheduledCollectionUpdates() as $collection) {
            $owner = $collection->getOwner();
            if (null === $owner || $uow->isScheduledForUpdate($owner) || $uow->isScheduledForInsert($owner)) {
                continue;
            }
            $field = $collection->getMapping()->fieldName;
            $entries[] = $this->entry($em, $user, AuditLogEntry::UPDATE, $owner, [$field => [
                array_map($this->value(...), $collection->getDeleteDiff()),
                array_map($this->value(...), $collection->getInsertDiff()),
            ]], $now);
        }

        $metadata = $em->getClassMetadata(AuditLogEntry::class);
        foreach (array_filter($entries) as $entry) {
            $em->persist($entry);
            $uow->computeChangeSet($metadata, $entry);
        }
    }

    /**
     * @param array<string, array{0: mixed, 1: mixed}> $changes
     */
    private function entry(EntityManagerInterface $em, AdminUser $user, string $action, object $entity, array $changes, \DateTimeImmutable $now): ?AuditLogEntry
    {
        if (\in_array($entity::class, self::IGNORED, true)) {
            return null;
        }
        $metadata = $em->getClassMetadata($entity::class);
        $id = $metadata->getIdentifierValues($entity);
        $label = $entity instanceof \Stringable ? (string) $entity : '';

        return new AuditLogEntry(
            $user->getUserIdentifier(),
            $action,
            $metadata->getReflectionClass()->getShortName(),
            mb_substr(implode(',', array_map($this->value(...), $id)), 0, 64),
            mb_substr($label, 0, 255),
            $changes,
            $now,
        );
    }

    /**
     * @param array<string, mixed> $changeSet
     *
     * @return array<string, array{0: mixed, 1: mixed}>
     */
    private function changes(array $changeSet, bool $insert): array
    {
        $changes = [];
        foreach ($changeSet as $field => $change) {
            if (\in_array($field, self::IGNORED_FIELDS, true) || !\is_array($change)) {
                continue;
            }
            [$old, $new] = [$this->value($change[0] ?? null), $this->value($change[1] ?? null)];
            if ($this->isSecret($field)) {
                [$old, $new] = [null === $old ? null : '***', null === $new ? null : '***'];
            }
            if ($old === $new || ($insert && null === $new)) {
                continue;
            }
            $changes[$field] = [$old, $new];
        }

        return $changes;
    }

    private function isSecret(string $field): bool
    {
        foreach (self::SECRET_FIELDS as $secret) {
            if (false !== stripos($field, $secret)) {
                return true;
            }
        }

        return false;
    }

    private function value(mixed $value): mixed
    {
        return match (true) {
            null === $value, \is_bool($value), \is_int($value), \is_float($value) => $value,
            \is_string($value) => mb_strlen($value) > 300 ? mb_substr($value, 0, 300).'…' : $value,
            $value instanceof \DateTimeInterface => $value->format(\DATE_ATOM),
            $value instanceof AbstractUid => $value->toRfc4122(),
            $value instanceof Money => $value->amount().' '.$value->currency(),
            $value instanceof \BackedEnum => $value->value,
            $value instanceof PersistentCollection, \is_array($value) => '[…]',
            $value instanceof \Stringable => mb_substr((string) $value, 0, 300),
            \is_object($value) && method_exists($value, 'getId') => $this->value($value->getId()),
            default => get_debug_type($value),
        };
    }
}
