<?php

declare(strict_types=1);

namespace App\Order\Domain;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Pool of license keys per product; a key is assigned to an order item on payment.
 */
#[ORM\Entity(readOnly: false)]
#[ORM\Table(name: 'license_key')]
#[ORM\UniqueConstraint(name: 'uniq_license_key', columns: ['product_id', 'code'])]
#[ORM\Index(name: 'idx_license_key_free', columns: ['product_id', 'order_item_id'])]
class LicenseKey implements \Stringable
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    private Uuid $id;

    #[ORM\Column(type: 'uuid', nullable: true)]
    private ?Uuid $orderItemId = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $assignedAt = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    public function __construct(
        #[ORM\Column(type: 'uuid')]
        private Uuid $productId,
        #[ORM\Column(length: 255)]
        private string $code,
        ?\DateTimeImmutable $createdAt = null,
    ) {
        $this->id = Uuid::v7();
        $this->code = trim($code);
        $this->createdAt = $createdAt ?? new \DateTimeImmutable();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getProductId(): Uuid
    {
        return $this->productId;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getOrderItemId(): ?Uuid
    {
        return $this->orderItemId;
    }

    public function isAssigned(): bool
    {
        return $this->orderItemId instanceof Uuid;
    }

    public function getAssignedAt(): ?\DateTimeImmutable
    {
        return $this->assignedAt;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function __toString(): string
    {
        return $this->code;
    }
}
