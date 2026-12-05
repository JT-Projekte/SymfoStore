<?php

declare(strict_types=1);

namespace App\Catalog\Domain;

use App\Shared\Domain\Timestampable;
use App\Shared\Domain\TimestampableTrait;
use App\Shared\Domain\Translation\Translatable;
use App\Shared\Domain\Translation\TranslatableTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Category tree: adjacency list (parent) for editing plus a closure table
 * (category_closure, rebuilt by CategoryTree) for fast subtree queries.
 *
 * @implements Translatable<CategoryTranslation>
 */
#[ORM\Entity]
#[ORM\Table(name: 'category')]
#[ORM\Index(name: 'idx_category_position', columns: ['position'])]
class Category implements Translatable, Timestampable, \Stringable
{
    use TimestampableTrait;
    /** @use TranslatableTrait<CategoryTranslation> */
    use TranslatableTrait;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: self::class, inversedBy: 'children')]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Category $parent = null;

    /** @var Collection<int, Category> */
    #[ORM\OneToMany(targetEntity: self::class, mappedBy: 'parent')]
    #[ORM\OrderBy(['position' => 'ASC'])]
    private Collection $children;

    /** @var Collection<string, CategoryTranslation> */
    #[ORM\OneToMany(targetEntity: CategoryTranslation::class, mappedBy: 'category', cascade: ['persist', 'remove'], orphanRemoval: true, indexBy: 'locale')]
    private Collection $translations;

    #[ORM\Column(type: 'integer')]
    private int $position = 0;

    #[ORM\Column]
    private bool $active = true;

    /** Shown in the main navigation. */
    #[ORM\Column]
    private bool $showInNavigation = true;

    #[ORM\ManyToOne(targetEntity: Media::class)]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Media $image = null;

    public function __construct()
    {
        $this->id = Uuid::v7();
        $this->children = new ArrayCollection();
        $this->translations = new ArrayCollection();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getParent(): ?self
    {
        return $this->parent;
    }

    public function setParent(?self $parent): void
    {
        if ($parent === $this) {
            throw new \InvalidArgumentException('A category cannot be its own parent.');
        }
        for ($ancestor = $parent; $ancestor instanceof self; $ancestor = $ancestor->getParent()) {
            if ($ancestor === $this) {
                throw new \InvalidArgumentException('Category tree must not contain cycles.');
            }
        }
        $this->parent = $parent;
    }

    /**
     * @return Collection<int, Category>
     */
    public function getChildren(): Collection
    {
        return $this->children;
    }

    /**
     * @return list<Category> from root to this category
     */
    public function getPath(): array
    {
        $path = [];
        for ($node = $this; $node instanceof self; $node = $node->getParent()) {
            array_unshift($path, $node);
        }

        return $path;
    }

    public function getDepth(): int
    {
        return \count($this->getPath()) - 1;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): void
    {
        $this->position = $position;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): void
    {
        $this->active = $active;
    }

    public function isShowInNavigation(): bool
    {
        return $this->showInNavigation;
    }

    public function setShowInNavigation(bool $showInNavigation): void
    {
        $this->showInNavigation = $showInNavigation;
    }

    public function getImage(): ?Media
    {
        return $this->image;
    }

    public function setImage(?Media $image): void
    {
        $this->image = $image;
    }

    public function getName(string $locale = 'de'): string
    {
        return $this->translation($locale)?->getName() ?? '';
    }

    public function getSlug(string $locale = 'de'): string
    {
        return $this->translation($locale)?->getSlug() ?? '';
    }

    public function __toString(): string
    {
        return str_repeat('— ', max(0, $this->getDepth())).$this->getName();
    }
}
