<?php

declare(strict_types=1);

namespace App\Catalog\Domain;

use App\Customer\Domain\Customer;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Product review by a customer who bought the product (verified purchase), published
 * after moderation. § 5b (3) UWG: the shop states how reviews are verified.
 */
#[ORM\Entity]
#[ORM\Table(name: 'product_review')]
#[ORM\UniqueConstraint(name: 'uniq_review_order_item', columns: ['order_item_id'])]
#[ORM\Index(name: 'idx_review_product_status', columns: ['product_id', 'status'])]
class Review
{
    public const string PENDING = 'pending';
    public const string APPROVED = 'approved';
    public const string REJECTED = 'rejected';

    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    private Uuid $id;

    #[ORM\Column(length: 10)]
    private string $status = self::PENDING;

    /** Public answer of the merchant. */
    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $reply = null;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: Product::class)]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Product $product,
        #[ORM\ManyToOne(targetEntity: Customer::class)]
        #[ORM\JoinColumn(onDelete: 'SET NULL')]
        private ?Customer $customer,
        /** The purchased order item this review is based on (verification). */
        #[ORM\Column(type: 'uuid')]
        private Uuid $orderItemId,
        #[ORM\Column(type: 'smallint')]
        #[Assert\Range(min: 1, max: 5)]
        private int $rating,
        #[ORM\Column(length: 120, nullable: true)]
        #[Assert\Length(max: 120)]
        private ?string $title,
        #[ORM\Column(type: 'text')]
        #[Assert\NotBlank]
        #[Assert\Length(min: 10, max: 5000)]
        private string $body,
        #[ORM\Column(length: 80)]
        #[Assert\NotBlank]
        #[Assert\Length(max: 80)]
        private string $authorName,
        #[ORM\Column(length: 5)]
        private string $locale,
        #[ORM\Column(type: 'datetime_immutable')]
        private \DateTimeImmutable $createdAt,
    ) {
        $this->id = Uuid::v7();
    }

    public function approve(): void
    {
        $this->status = self::APPROVED;
    }

    public function reject(): void
    {
        $this->status = self::REJECTED;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getProduct(): Product
    {
        return $this->product;
    }

    public function getCustomer(): ?Customer
    {
        return $this->customer;
    }

    public function getOrderItemId(): Uuid
    {
        return $this->orderItemId;
    }

    public function getRating(): int
    {
        return $this->rating;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function getBody(): string
    {
        return $this->body;
    }

    public function getAuthorName(): string
    {
        return $this->authorName;
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): void
    {
        $this->status = \in_array($status, [self::PENDING, self::APPROVED, self::REJECTED], true) ? $status : self::PENDING;
    }

    public function getReply(): ?string
    {
        return $this->reply;
    }

    public function setReply(?string $reply): void
    {
        $this->reply = null === $reply || '' === trim($reply) ? null : trim($reply);
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
