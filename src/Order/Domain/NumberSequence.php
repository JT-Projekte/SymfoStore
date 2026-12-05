<?php

declare(strict_types=1);

namespace App\Order\Domain;

use Doctrine\ORM\Mapping as ORM;

/**
 * Gapless number range (orders, invoices, credit notes). The row is locked
 * (SELECT … FOR UPDATE) while a number is drawn inside the business transaction,
 * so a rollback also rolls back the counter – no gaps, no duplicates.
 */
#[ORM\Entity]
#[ORM\Table(name: 'number_sequence')]
class NumberSequence
{
    public const string ORDER = 'order';
    public const string INVOICE = 'invoice';
    public const string CREDIT_NOTE = 'credit_note';

    public function __construct(
        #[ORM\Id]
        #[ORM\Column(length: 30)]
        private string $name,
        /** Prefix with optional {Y} placeholder, e.g. "RE-{Y}-". */
        #[ORM\Column(length: 20)]
        private string $prefix,
        #[ORM\Column(type: 'integer')]
        private int $nextValue = 1,
        #[ORM\Column(type: 'smallint')]
        private int $padding = 5,
    ) {
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getPrefix(): string
    {
        return $this->prefix;
    }

    public function setPrefix(string $prefix): void
    {
        $this->prefix = $prefix;
    }

    public function getNextValue(): int
    {
        return $this->nextValue;
    }

    public function getPadding(): int
    {
        return $this->padding;
    }

    public function draw(\DateTimeImmutable $now): string
    {
        $number = str_replace('{Y}', $now->format('Y'), $this->prefix).str_pad((string) $this->nextValue, $this->padding, '0', \STR_PAD_LEFT);
        ++$this->nextValue;

        return $number;
    }
}
