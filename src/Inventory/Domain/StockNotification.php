<?php

declare(strict_types=1);

namespace App\Inventory\Domain;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * "Notify me when available" request (double opt-in). Deleted after the notification
 * or when unconfirmed for 7 days.
 */
#[ORM\Entity]
#[ORM\Table(name: 'stock_notification')]
#[ORM\UniqueConstraint(name: 'uniq_stock_notification', columns: ['variant_id', 'email'])]
#[ORM\Index(name: 'idx_stock_notification_token', columns: ['token'])]
class StockNotification
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    private Uuid $id;

    #[ORM\Column(length: 64)]
    private string $token;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $confirmedAt = null;

    public function __construct(
        #[ORM\Column(type: 'uuid')]
        private Uuid $variantId,
        #[ORM\Column(length: 180)]
        private string $email,
        #[ORM\Column(length: 5)]
        private string $locale,
        #[ORM\Column(type: 'datetime_immutable')]
        private \DateTimeImmutable $createdAt,
    ) {
        $this->id = Uuid::v7();
        $this->email = mb_strtolower(trim($email));
        $this->token = bin2hex(random_bytes(32));
    }

    public function confirm(\DateTimeImmutable $now): void
    {
        $this->confirmedAt ??= $now;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getVariantId(): Uuid
    {
        return $this->variantId;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function getToken(): string
    {
        return $this->token;
    }

    public function isConfirmed(): bool
    {
        return $this->confirmedAt instanceof \DateTimeImmutable;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
