<?php

declare(strict_types=1);

namespace App\Customer\Infrastructure\EventListener;

use App\Catalog\Domain\Review;
use App\Customer\Application\CustomerDataExportEvent;
use App\Customer\Domain\WishlistItem;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/**
 * GDPR export (art. 15/20): wishlist and written reviews.
 */
#[AsEventListener]
final readonly class WishlistAndReviewExportListener
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function __invoke(CustomerDataExportEvent $event): void
    {
        $event->data['wishlist'] = array_map(static fn (WishlistItem $i): array => [
            'product' => $i->getProduct()->getName(),
            'addedAt' => $i->getCreatedAt()->format(\DATE_ATOM),
        ], $this->em->getRepository(WishlistItem::class)->findBy(['customer' => $event->customer]));

        $event->data['reviews'] = array_map(static fn (Review $r): array => [
            'product' => $r->getProduct()->getName(),
            'rating' => $r->getRating(),
            'title' => $r->getTitle(),
            'text' => $r->getBody(),
            'name' => $r->getAuthorName(),
            'status' => $r->getStatus(),
            'createdAt' => $r->getCreatedAt()->format(\DATE_ATOM),
        ], $this->em->getRepository(Review::class)->findBy(['customer' => $event->customer]));
    }
}
