<?php

declare(strict_types=1);

namespace App\Integration\Domain;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Bearer token for the REST API. Only a SHA-256 hash is stored; the token itself is
 * shown once when it is created.
 */
#[ORM\Entity]
#[ORM\Table(name: 'api_token')]
#[ORM\UniqueConstraint(name: 'uniq_api_token_hash', columns: ['token_hash'])]
class ApiToken implements \Stringable
{
    public const string READ = 'read';
    public const string WRITE = 'write';

    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    private Uuid $id;

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank]
    private string $name = '';

    #[ORM\Column(length: 10)]
    #[Assert\Choice(choices: [self::READ, self::WRITE])]
    private string $scope = self::READ;

    #[ORM\Column(length: 64)]
    private string $tokenHash;

    /** First characters, to recognise a token in lists. */
    #[ORM\Column(length: 12)]
    private string $prefix;

    #[ORM\Column]
    private bool $active = true;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $lastUsedAt = null;

    /** Plain token, only available right after creation (not persisted). */
    private ?string $plainToken;

    public function __construct()
    {
        $this->id = Uuid::v7();
        $this->createdAt = new \DateTimeImmutable();
        $this->plainToken = 'sfs_'.bin2hex(random_bytes(24));
        $this->tokenHash = self::hash($this->plainToken);
        $this->prefix = substr($this->plainToken, 0, 12);
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    public function markUsed(\DateTimeImmutable $now): void
    {
        $this->lastUsedAt = $now;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getScope(): string
    {
        return $this->scope;
    }

    public function setScope(string $scope): void
    {
        $this->scope = $scope;
    }

    public function canWrite(): bool
    {
        return self::WRITE === $this->scope;
    }

    public function getPrefix(): string
    {
        return $this->prefix;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): void
    {
        $this->active = $active;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getLastUsedAt(): ?\DateTimeImmutable
    {
        return $this->lastUsedAt;
    }

    public function getPlainToken(): ?string
    {
        return $this->plainToken;
    }

    /**
     * Drops the plain token from memory once it has been shown.
     */
    public function forgetPlainToken(): void
    {
        $this->plainToken = null;
    }

    public function __toString(): string
    {
        return $this->name.' ('.$this->prefix.'…)';
    }
}
