<?php

declare(strict_types=1);

namespace App\Pricing\Application;

use App\Catalog\Application\CategoryTree;
use App\Pricing\Domain\Promotion;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\Uid\Uuid;

final readonly class PromotionService
{
    public function __construct(
        private EntityManagerInterface $em,
        private CategoryTree $tree,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @return list<array{promotion: Promotion, categoryIds: list<string>|null}> categoryIds null = whole cart
     */
    public function applicable(?Uuid $groupId): array
    {
        $now = $this->clock->now();
        $result = [];
        foreach ($this->em->getRepository(Promotion::class)->findBy(['active' => true], ['createdAt' => 'ASC']) as $promotion) {
            if (!$promotion->isApplicable($now, $groupId)) {
                continue;
            }
            $categoryIds = null;
            if (!$promotion->getCategories()->isEmpty()) {
                $categoryIds = [];
                foreach ($promotion->getCategories() as $category) {
                    foreach ($this->tree->subtreeIds($category->getId()) as $binaryId) {
                        $categoryIds[] = Uuid::fromBinary($binaryId)->toRfc4122();
                    }
                }
                $categoryIds = array_values(array_unique($categoryIds));
            }
            $result[] = ['promotion' => $promotion, 'categoryIds' => $categoryIds];
        }

        return $result;
    }
}
