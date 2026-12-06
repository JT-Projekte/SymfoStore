<?php

declare(strict_types=1);

namespace App\Order\Application;

use App\Catalog\Application\ProductFiles;
use App\Catalog\Domain\ProductFile;
use App\Order\Domain\LicenseKey;
use App\Order\Domain\Order;
use App\Order\Domain\OrderHistoryEntry;
use App\Order\Domain\OrderItem;
use App\Settings\Application\ShopSettingsProvider;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Digital goods: signed, expiring download links (also for guests) and license keys.
 */
final readonly class DigitalDelivery
{
    public function __construct(
        private ProductFiles $files,
        private UriSigner $signer,
        private UrlGeneratorInterface $urls,
        private ShopSettingsProvider $settings,
        private EntityManagerInterface $em,
        private Connection $connection,
        private ClockInterface $clock,
    ) {
    }

    public function isDeliverable(Order $order): bool
    {
        return $order->isPaid() && !$order->isCancelled();
    }

    /**
     * @return array<string, list<array{file: ProductFile, url: string}>> per order item id
     */
    public function downloads(Order $order, ?\DateInterval $validity = null): array
    {
        if (!$this->isDeliverable($order)) {
            return [];
        }
        $validity ??= new \DateInterval('PT24H');
        $expires = $this->clock->now()->add($validity);
        $result = [];
        foreach ($order->getItems() as $item) {
            if (!$item->isDigital() || null === $item->getProductId()) {
                continue;
            }
            foreach ($this->files->filesOf($item->getProductId()) as $file) {
                $url = $this->urls->generate('digital_download', ['itemId' => $item->getId()->toRfc4122(), 'fileId' => $file->getId()->toRfc4122()], UrlGeneratorInterface::ABSOLUTE_URL);
                $result[$item->getId()->toRfc4122()][] = ['file' => $file, 'url' => $this->signer->sign($url, $expires)];
            }
        }

        return $result;
    }

    /**
     * Links for the payment mail: valid for the configured number of days.
     *
     * @return array<string, list<array{file: ProductFile, url: string}>>
     */
    public function mailDownloads(Order $order): array
    {
        return $this->downloads($order, new \DateInterval('P'.$this->settings->get()->downloadLinkDays.'D'));
    }

    public function remainingDownloads(OrderItem $item): ?int
    {
        $limit = $this->settings->get()->downloadLimit;

        return 0 === $limit ? null : max(0, $limit * $item->getQuantity() - $item->getDownloadCount());
    }

    /**
     * @return array<string, list<string>> license codes per order item id
     */
    public function licenseKeys(Order $order): array
    {
        if (!$this->isDeliverable($order)) {
            return [];
        }
        $ids = array_map(static fn (OrderItem $i): Uuid => $i->getId(), $order->getItems()->toArray());
        $result = [];
        foreach ($this->em->getRepository(LicenseKey::class)->findBy(['orderItemId' => $ids], ['assignedAt' => 'ASC']) as $key) {
            $result[(string) $key->getOrderItemId()?->toRfc4122()][] = $key->getCode();
        }

        return $result;
    }

    /**
     * Assigns one free key per purchased unit, atomically (no double assignment under
     * concurrent payments). Missing keys are logged on the order for the merchant.
     */
    public function assignLicenseKeys(Order $order): void
    {
        $now = $this->clock->now();
        foreach ($order->getItems() as $item) {
            if (!$item->isDigital() || null === $item->getProductId()) {
                continue;
            }
            $assigned = (int) $this->connection->fetchOne('SELECT COUNT(*) FROM license_key WHERE order_item_id = ?', [$item->getId()->toBinary()]);
            $missing = $item->getQuantity() - $assigned;
            $hasPool = (int) $this->connection->fetchOne('SELECT COUNT(*) FROM license_key WHERE product_id = ?', [$item->getProductId()->toBinary()]) > 0;
            if ($missing <= 0 || !$hasPool) {
                continue;
            }
            $updated = (int) $this->connection->executeStatement(
                'UPDATE license_key SET order_item_id = ?, assigned_at = ? WHERE product_id = ? AND order_item_id IS NULL ORDER BY created_at ASC, id ASC LIMIT '.$missing,
                [$item->getId()->toBinary(), $now->format('Y-m-d H:i:s'), $item->getProductId()->toBinary()],
            );
            if ($updated < $missing) {
                $order->log(OrderHistoryEntry::TYPE_NOTE, 'history.license_keys_missing', $now, 'system', ['sku' => $item->getSku(), 'count' => $missing - $updated]);
            }
        }
    }

    /**
     * Free keys per product (for the admin and low-stock warnings).
     */
    public function freeKeyCount(Uuid $productId): int
    {
        return (int) $this->connection->fetchOne('SELECT COUNT(*) FROM license_key WHERE product_id = ? AND order_item_id IS NULL', [$productId->toBinary()]);
    }
}
