<?php

declare(strict_types=1);

namespace App\Seo\Domain;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Aggregated 404 hits per path (no IP addresses are stored).
 */
#[ORM\Entity]
#[ORM\Table(name: 'seo_not_found')]
#[ORM\UniqueConstraint(name: 'uniq_seo_not_found_hash', columns: ['path_hash'])]
class NotFoundLog
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 500)]
    private string $path;

    /** sha1 of the path – unique index (paths can exceed index length limits). */
    #[ORM\Column(length: 40)]
    private string $pathHash;

    #[ORM\Column(type: 'integer')]
    private int $hits = 1;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $lastReferer = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $firstSeenAt;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $lastSeenAt;

    public function __construct(string $path, \DateTimeImmutable $now)
    {
        $this->id = Uuid::v7();
        $this->path = mb_substr($path, 0, 500);
        $this->pathHash = self::hash($this->path);
        $this->firstSeenAt = $now;
        $this->lastSeenAt = $now;
    }

    public static function hash(string $path): string
    {
        return sha1(mb_substr($path, 0, 500));
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getHits(): int
    {
        return $this->hits;
    }

    public function getLastReferer(): ?string
    {
        return $this->lastReferer;
    }

    public function getFirstSeenAt(): \DateTimeImmutable
    {
        return $this->firstSeenAt;
    }

    public function getLastSeenAt(): \DateTimeImmutable
    {
        return $this->lastSeenAt;
    }
}
