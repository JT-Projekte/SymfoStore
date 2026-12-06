<?php

declare(strict_types=1);

namespace App\Catalog\Application;

use App\Catalog\Domain\Product;
use App\Catalog\Domain\Review;
use Doctrine\ORM\EntityManagerInterface;
use Twig\Attribute\AsTwigFunction;

final readonly class ReviewQuery
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    /**
     * @return array{average: float, count: int}|null null without approved reviews
     */
    #[AsTwigFunction('review_summary')]
    public function summary(Product $product): ?array
    {
        /** @var array{avg_rating: string|float|null, review_count: int|string} $row */
        $row = $this->em->getConnection()->fetchAssociative(
            'SELECT AVG(rating) AS avg_rating, COUNT(*) AS review_count FROM product_review WHERE product_id = ? AND status = ?',
            [$product->getId()->toBinary(), Review::APPROVED],
        );

        return 0 === (int) $row['review_count'] ? null : ['average' => round((float) $row['avg_rating'], 1), 'count' => (int) $row['review_count']];
    }

    /**
     * @return list<Review>
     */
    #[AsTwigFunction('latest_reviews')]
    public function latest(Product $product, int $limit = 10): array
    {
        return array_values($this->em->getRepository(Review::class)->findBy(['product' => $product, 'status' => Review::APPROVED], ['createdAt' => 'DESC'], $limit));
    }
}
