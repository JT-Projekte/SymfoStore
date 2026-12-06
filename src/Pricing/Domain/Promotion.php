<?php

declare(strict_types=1);

namespace App\Pricing\Domain;

use App\Catalog\Domain\Category;
use App\Customer\Domain\CustomerGroup;
use App\Shared\Domain\Money;
use App\Shared\Domain\Timestampable;
use App\Shared\Domain\TimestampableTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Automatic cart discount without a code, e.g. "10 % auf alle Kerzen" or "5 € ab 50 €".
 * Applies to the products of the selected categories (incl. subcategories) or to the
 * whole cart. Several active promotions add up; a coupon is applied afterwards.
 */
#[ORM\Entity]
#[ORM\Table(name: 'promotion')]
#[ORM\Index(name: 'idx_promotion_active', columns: ['active'])]
class Promotion implements Timestampable, \Stringable
{
    use TimestampableTrait;

    public const string PERCENTAGE = 'percentage';
    public const string FIXED = 'fixed';

    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    private Uuid $id;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank]
    private string $name = '';

    /** Shown to customers in cart and checkout. */
    #[ORM\Column(length: 120)]
    #[Assert\NotBlank]
    private string $label = '';

    #[ORM\Column]
    private bool $active = true;

    #[ORM\Column(length: 12)]
    #[Assert\Choice(choices: [self::PERCENTAGE, self::FIXED])]
    private string $discountType = self::PERCENTAGE;

    /** Percentage in basis points (1000 = 10 %) or fixed amount in minor units. */
    #[ORM\Column(type: 'integer')]
    #[Assert\Positive]
    private int $value = 1000;

    /** Minimum goods value of the cart (gross, minor units). */
    #[ORM\Column(type: 'integer', nullable: true)]
    #[Assert\PositiveOrZero]
    private ?int $minimumSubtotal = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $startsAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $endsAt = null;

    #[ORM\ManyToOne(targetEntity: CustomerGroup::class)]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?CustomerGroup $customerGroup = null;

    /** @var Collection<int, Category> */
    #[ORM\ManyToMany(targetEntity: Category::class)]
    #[ORM\JoinTable(name: 'promotion_category')]
    private Collection $categories;

    public function __construct()
    {
        $this->id = Uuid::v7();
        $this->categories = new ArrayCollection();
    }

    public function isApplicable(\DateTimeImmutable $now, ?Uuid $groupId): bool
    {
        return $this->active
            && (!$this->startsAt instanceof \DateTimeImmutable || $this->startsAt <= $now)
            && (!$this->endsAt instanceof \DateTimeImmutable || $this->endsAt > $now)
            && (!$this->customerGroup instanceof CustomerGroup || $this->customerGroup->getId()->equals($groupId ?? Uuid::fromString('00000000-0000-0000-0000-000000000000')));
    }

    /**
     * Discount on the eligible goods value (never more than that value).
     */
    public function discountFor(Money $eligible, Money $cartSubtotal): Money
    {
        if (!$eligible->isPositive() || (null !== $this->minimumSubtotal && $cartSubtotal->amount() < $this->minimumSubtotal)) {
            return Money::zero($eligible->currency());
        }
        $discount = self::PERCENTAGE === $this->discountType
            ? $eligible->percentage($this->value)
            : Money::ofMinor($this->value, $eligible->currency());

        return $discount->min($eligible);
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function setLabel(string $label): void
    {
        $this->label = $label;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): void
    {
        $this->active = $active;
    }

    public function getDiscountType(): string
    {
        return $this->discountType;
    }

    public function setDiscountType(string $discountType): void
    {
        $this->discountType = $discountType;
    }

    public function getValue(): int
    {
        return $this->value;
    }

    public function setValue(int $value): void
    {
        $this->value = $value;
    }

    public function getMinimumSubtotal(): ?int
    {
        return $this->minimumSubtotal;
    }

    public function setMinimumSubtotal(?int $minimumSubtotal): void
    {
        $this->minimumSubtotal = $minimumSubtotal;
    }

    public function getStartsAt(): ?\DateTimeImmutable
    {
        return $this->startsAt;
    }

    public function setStartsAt(?\DateTimeImmutable $startsAt): void
    {
        $this->startsAt = $startsAt;
    }

    public function getEndsAt(): ?\DateTimeImmutable
    {
        return $this->endsAt;
    }

    public function setEndsAt(?\DateTimeImmutable $endsAt): void
    {
        $this->endsAt = $endsAt;
    }

    public function getCustomerGroup(): ?CustomerGroup
    {
        return $this->customerGroup;
    }

    public function setCustomerGroup(?CustomerGroup $customerGroup): void
    {
        $this->customerGroup = $customerGroup;
    }

    /**
     * @return Collection<int, Category>
     */
    public function getCategories(): Collection
    {
        return $this->categories;
    }

    public function addCategory(Category $category): void
    {
        if (!$this->categories->contains($category)) {
            $this->categories->add($category);
        }
    }

    public function removeCategory(Category $category): void
    {
        $this->categories->removeElement($category);
    }

    public function __toString(): string
    {
        return $this->name;
    }
}
