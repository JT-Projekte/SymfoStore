<?php

declare(strict_types=1);

namespace App\Inventory\Application;

use App\Catalog\Domain\ProductVariant;
use App\Catalog\UI\Storefront\CatalogUrlGenerator;
use App\Inventory\Domain\StockNotification;
use App\Shared\Application\Mail\ShopMailer;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Back-in-stock notifications with double opt-in. Personal data is kept only as long
 * as needed: confirmed requests are deleted after the notification, unconfirmed ones
 * after 7 days.
 */
final readonly class StockNotifications
{
    public const int UNCONFIRMED_DAYS = 7;

    public function __construct(
        private EntityManagerInterface $em,
        private StockQuery $stock,
        private ShopMailer $mailer,
        private UrlGeneratorInterface $urls,
        private CatalogUrlGenerator $catalogUrls,
        private ClockInterface $clock,
    ) {
    }

    public function request(ProductVariant $variant, string $email, string $locale): void
    {
        $existing = $this->em->getRepository(StockNotification::class)->findOneBy(['variantId' => $variant->getId(), 'email' => mb_strtolower(trim($email))]);
        if ($existing instanceof StockNotification && $existing->isConfirmed()) {
            return;
        }
        $notification = $existing ?? new StockNotification($variant->getId(), $email, $locale, $this->clock->now());
        $this->em->persist($notification);
        $this->em->flush();

        $this->mailer->send($notification->getEmail(), 'email.stock.confirm.subject', 'stock/confirm', [
            'product' => $variant->getProduct()->getName($locale),
            'variant' => $variant->getOptionLabel($locale),
            'confirmUrl' => $this->urls->generate('stock_notification_confirm', ['token' => $notification->getToken(), '_locale' => $locale], UrlGeneratorInterface::ABSOLUTE_URL),
        ], $locale);
    }

    public function confirm(string $token): ?StockNotification
    {
        $notification = $this->em->getRepository(StockNotification::class)->findOneBy(['token' => $token]);
        if (!$notification instanceof StockNotification) {
            return null;
        }
        $notification->confirm($this->clock->now());
        $this->em->flush();

        return $notification;
    }

    /**
     * @return int notifications sent
     */
    public function sendDue(): int
    {
        $repository = $this->em->getRepository(StockNotification::class);
        $sent = 0;
        foreach ($repository->findAll() as $notification) {
            if (!$notification->isConfirmed()) {
                if ($notification->getCreatedAt() < $this->clock->now()->modify('-'.self::UNCONFIRMED_DAYS.' days')) {
                    $this->em->remove($notification);
                }
                continue;
            }
            $variant = $this->em->find(ProductVariant::class, $notification->getVariantId());
            if (!$variant instanceof ProductVariant || !$variant->isActive()) {
                $this->em->remove($notification);
                continue;
            }
            $available = $this->stock->availableFor($variant->getId());
            if (null !== $available && $available <= 0) {
                continue;
            }
            $locale = $notification->getLocale();
            $this->mailer->send($notification->getEmail(), 'email.stock.available.subject', 'stock/available', [
                'product' => $variant->getProduct()->getName($locale),
                'variant' => $variant->getOptionLabel($locale),
                'productUrl' => $this->catalogUrls->productUrl($variant->getProduct(), $locale, true).'?variant='.$variant->getId()->toRfc4122(),
            ], $locale, ['product' => $variant->getProduct()->getName($locale)]);
            $this->em->remove($notification);
            ++$sent;
        }
        $this->em->flush();

        return $sent;
    }

    public function findVariant(string $variantId): ?ProductVariant
    {
        if (!Uuid::isValid($variantId)) {
            return null;
        }
        $variant = $this->em->find(ProductVariant::class, Uuid::fromString($variantId));

        return $variant instanceof ProductVariant && $variant->isActive() ? $variant : null;
    }
}
