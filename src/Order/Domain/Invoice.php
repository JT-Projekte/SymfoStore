<?php

declare(strict_types=1);

namespace App\Order\Domain;

use App\Shared\Domain\Money;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Immutable invoice (GoBD): all content is a snapshot taken at issue time; there are no setters.
 * Corrections are made with credit notes.
 */
#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: 'invoice')]
class Invoice
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    /**
     * @param array<string, mixed> $document full snapshot (seller, buyer, lines, totals) used to render the PDF
     */
    public function __construct(
        #[ORM\ManyToOne(targetEntity: Order::class)]
        #[ORM\JoinColumn(nullable: false)]
        private Order $order,
        #[ORM\Column(length: 32, unique: true)]
        private string $number,
        #[ORM\Column(type: 'datetime_immutable')]
        private \DateTimeImmutable $issuedAt,
        #[ORM\Column(length: 3)]
        private string $currency,
        #[ORM\Column(type: 'integer')]
        private int $total,
        #[ORM\Column(type: 'integer')]
        private int $taxTotal,
        #[ORM\Column(type: 'json')]
        private array $document,
        #[ORM\Column(length: 255)]
        private string $pdfPath,
    ) {
        $this->id = Uuid::v7();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getOrder(): Order
    {
        return $this->order;
    }

    public function getNumber(): string
    {
        return $this->number;
    }

    public function getIssuedAt(): \DateTimeImmutable
    {
        return $this->issuedAt;
    }

    public function getTotal(): Money
    {
        return Money::ofMinor($this->total, $this->currency);
    }

    public function getTaxTotal(): Money
    {
        return Money::ofMinor($this->taxTotal, $this->currency);
    }

    /**
     * @return array<string, mixed>
     */
    public function getDocument(): array
    {
        return $this->document;
    }

    public function getPdfPath(): string
    {
        return $this->pdfPath;
    }
}
