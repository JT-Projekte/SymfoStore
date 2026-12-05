<?php

declare(strict_types=1);

namespace App\Catalog\Domain;

use Doctrine\ORM\Mapping as ORM;

/**
 * Closure table row: "ancestor" is an ancestor of (or equal to) "descendant" at the given depth.
 * Maintained exclusively by App\Catalog\Application\CategoryTree.
 */
#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: 'category_closure')]
#[ORM\Index(name: 'idx_category_closure_descendant', columns: ['descendant_id'])]
class CategoryClosure
{
    public function __construct(
        #[ORM\Id]
        #[ORM\ManyToOne(targetEntity: Category::class)]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Category $ancestor,
        #[ORM\Id]
        #[ORM\ManyToOne(targetEntity: Category::class)]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Category $descendant,
        #[ORM\Column(type: 'smallint')]
        private int $depth,
    ) {
    }

    public function getAncestor(): Category
    {
        return $this->ancestor;
    }

    public function getDescendant(): Category
    {
        return $this->descendant;
    }

    public function getDepth(): int
    {
        return $this->depth;
    }
}
