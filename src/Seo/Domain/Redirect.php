<?php

declare(strict_types=1);

namespace App\Seo\Domain;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Manual or automatic redirect from a path that no longer exists.
 */
#[ORM\Entity]
#[ORM\Table(name: 'seo_redirect')]
#[UniqueEntity(fields: ['fromPath'])]
class Redirect implements \Stringable
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(type: 'integer')]
    private int $hits = 0;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $lastHitAt = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    public function __construct(
        #[ORM\Column(length: 500, unique: true)]
        #[Assert\NotBlank]
        #[Assert\Regex('#^/#', message: 'seo.path_must_start_with_slash')]
        private string $fromPath = '',
        #[ORM\Column(length: 500)]
        #[Assert\NotBlank]
        private string $toPath = '',
        #[ORM\Column(type: 'smallint')]
        #[Assert\Choice(choices: [301, 302])]
        private int $statusCode = 301,
    ) {
        $this->id = Uuid::v7();
        $this->fromPath = self::normalize($fromPath);
        $this->createdAt = new \DateTimeImmutable();
    }

    public static function normalize(string $path): string
    {
        $path = '/'.ltrim(trim($path), '/');

        return '/' === $path ? $path : rtrim($path, '/');
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getFromPath(): string
    {
        return $this->fromPath;
    }

    public function setFromPath(string $fromPath): void
    {
        $this->fromPath = self::normalize($fromPath);
    }

    public function getToPath(): string
    {
        return $this->toPath;
    }

    public function setToPath(string $toPath): void
    {
        $this->toPath = trim($toPath);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function setStatusCode(int $statusCode): void
    {
        $this->statusCode = $statusCode;
    }

    public function getHits(): int
    {
        return $this->hits;
    }

    public function getLastHitAt(): ?\DateTimeImmutable
    {
        return $this->lastHitAt;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function __toString(): string
    {
        return $this->fromPath.' → '.$this->toPath;
    }
}
