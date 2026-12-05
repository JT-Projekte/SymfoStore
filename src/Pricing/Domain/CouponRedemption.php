<?php

declare(strict_types=1);

namespace App\Pricing\Domain;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: 'coupon_redemption')]
#[ORM\Index(name: 'idx_coupon_redemption_email', columns: ['coupon_id', 'customer_email'])]
class CouponRedemption
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: Coupon::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Coupon $coupon;

    /** Order id (no foreign key – modules stay decoupled). */
    #[ORM\Column(type: 'uuid')]
    private Uuid $orderId;

    #[ORM\Column(length: 180)]
    private string $customerEmail;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $redeemedAt;

    public function __construct(Coupon $coupon, Uuid $orderId, string $customerEmail, \DateTimeImmutable $redeemedAt)
    {
        $this->id = Uuid::v7();
        $this->coupon = $coupon;
        $this->orderId = $orderId;
        $this->customerEmail = mb_strtolower($customerEmail);
        $this->redeemedAt = $redeemedAt;
    }

    public function getCoupon(): Coupon
    {
        return $this->coupon;
    }

    public function getOrderId(): Uuid
    {
        return $this->orderId;
    }
}
