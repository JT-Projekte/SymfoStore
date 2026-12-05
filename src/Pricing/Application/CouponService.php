<?php

declare(strict_types=1);

namespace App\Pricing\Application;

use App\Pricing\Domain\Coupon;
use App\Pricing\Domain\CouponRedemption;
use App\Shared\Domain\Money;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Public API of the Pricing module for coupons.
 */
final readonly class CouponService
{
    public function __construct(
        private EntityManagerInterface $em,
        private ClockInterface $clock,
    ) {
    }

    public function find(string $code): ?Coupon
    {
        return $this->em->getRepository(Coupon::class)->findOneBy(['code' => Coupon::normalize($code)]);
    }

    /**
     * Returns null when the coupon can be applied, otherwise a translation key.
     */
    public function rejectionReason(Coupon $coupon, Money $subtotal, ?string $customerEmail): ?string
    {
        $reason = $coupon->rejectionReason($subtotal, $this->clock->now());
        if (null !== $reason) {
            return $reason;
        }

        if (null !== $coupon->getPerCustomerLimit() && null !== $customerEmail) {
            $used = (int) $this->em->createQueryBuilder()
                ->select('COUNT(r.id)')
                ->from(CouponRedemption::class, 'r')
                ->where('r.coupon = :coupon')
                ->andWhere('r.customerEmail = :email')
                ->setParameter('coupon', $coupon->getId(), 'uuid')
                ->setParameter('email', mb_strtolower($customerEmail))
                ->getQuery()
                ->getSingleScalarResult();
            if ($used >= $coupon->getPerCustomerLimit()) {
                return 'coupon.already_used';
            }
        }

        return null;
    }

    /**
     * Records a redemption inside the order placement transaction (row-locked usage counter).
     */
    public function redeem(Coupon $coupon, Uuid $orderId, string $customerEmail): void
    {
        $this->em->lock($coupon, LockMode::PESSIMISTIC_WRITE);
        $this->em->refresh($coupon);
        if (null !== $coupon->getUsageLimit() && $coupon->getUsedCount() >= $coupon->getUsageLimit()) {
            throw new \DomainException('coupon.exhausted');
        }
        $coupon->registerUsage();
        $this->em->persist(new CouponRedemption($coupon, $orderId, $customerEmail, $this->clock->now()));
    }
}
