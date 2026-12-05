<?php

declare(strict_types=1);

namespace App\Shared\Domain;

use Brick\Math\RoundingMode;
use Brick\Money\AllocationMode;
use Brick\Money\Context\DefaultContext;
use Brick\Money\Currency;
use Brick\Money\Money as BrickMoney;
use Doctrine\ORM\Mapping as ORM;

/**
 * Immutable money value: integer minor units + ISO 4217 currency code.
 *
 * Never use floats for money. All arithmetic is delegated to brick/money and
 * rounds half up to the currency's minor unit where rounding is unavoidable.
 */
#[ORM\Embeddable]
final class Money implements \JsonSerializable, \Stringable
{
    private function __construct(
        #[ORM\Column(type: 'integer')]
        private int $amount,
        #[ORM\Column(type: 'string', length: 3)]
        private string $currency,
    ) {
    }

    public static function ofMinor(int $amount, string $currency): self
    {
        return new self($amount, self::normalizeCurrency($currency));
    }

    /**
     * @param numeric-string|int $amount decimal major-unit amount, e.g. "19.99"
     */
    public static function of(string|int $amount, string $currency): self
    {
        $brick = BrickMoney::of($amount, self::normalizeCurrency($currency), roundingMode: RoundingMode::HalfUp);

        return self::fromBrick($brick);
    }

    public static function zero(string $currency): self
    {
        return new self(0, self::normalizeCurrency($currency));
    }

    public static function fromBrick(BrickMoney $money): self
    {
        return new self($money->getMinorAmount()->toInt(), $money->getCurrency()->getCurrencyCode());
    }

    /**
     * @param list<self> $monies
     */
    public static function sum(array $monies, string $currency): self
    {
        $total = self::zero($currency);
        foreach ($monies as $money) {
            $total = $total->plus($money);
        }

        return $total;
    }

    public function amount(): int
    {
        return $this->amount;
    }

    public function currency(): string
    {
        return $this->currency;
    }

    /**
     * Decimal string in major units, e.g. "19.99" – for APIs, feeds and form fields.
     */
    public function toDecimal(): string
    {
        return (string) $this->toBrick()->getAmount();
    }

    public function toBrick(): BrickMoney
    {
        return BrickMoney::ofMinor($this->amount, $this->currency);
    }

    public function plus(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->amount + $other->amount, $this->currency);
    }

    public function minus(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->amount - $other->amount, $this->currency);
    }

    public function multipliedBy(int $factor): self
    {
        return new self($this->amount * $factor, $this->currency);
    }

    /**
     * Multiplies by a rational ratio, rounding half up (e.g. 15 % discount = ratio(15, 100)).
     */
    public function multipliedByRatio(int $numerator, int $denominator): self
    {
        if (0 === $denominator) {
            throw new \InvalidArgumentException('Denominator must not be zero.');
        }

        $result = $this->toBrick()->toRational()
            ->multipliedBy($numerator)
            ->dividedBy($denominator)
            ->toContext(new DefaultContext(), RoundingMode::HalfUp);

        return self::fromBrick($result);
    }

    /**
     * Percentage in basis points (1 % = 100 bp), rounded half up.
     */
    public function percentage(int $basisPoints): self
    {
        return $this->multipliedByRatio($basisPoints, 10_000);
    }

    /**
     * Net amount contained in this gross amount for the given tax rate (basis points).
     */
    public function grossToNet(int $taxRateBasisPoints): self
    {
        return $this->multipliedByRatio(10_000, 10_000 + $taxRateBasisPoints);
    }

    public function netToGross(int $taxRateBasisPoints): self
    {
        return $this->multipliedByRatio(10_000 + $taxRateBasisPoints, 10_000);
    }

    /**
     * Tax contained in this gross amount: gross - net (so that net + tax == gross exactly).
     */
    public function taxFromGross(int $taxRateBasisPoints): self
    {
        return $this->minus($this->grossToNet($taxRateBasisPoints));
    }

    /**
     * Splits this amount by ratios without losing a cent (largest-remainder method).
     *
     * @param non-empty-list<int> $ratios
     *
     * @return list<self>
     */
    public function allocate(array $ratios): array
    {
        if (array_sum($ratios) <= 0) {
            return array_map(fn (): self => self::zero($this->currency), $ratios);
        }

        return array_map(
            self::fromBrick(...),
            $this->toBrick()->allocate($ratios, AllocationMode::FloorToLargestRemainder),
        );
    }

    public function negated(): self
    {
        return new self(-$this->amount, $this->currency);
    }

    public function isZero(): bool
    {
        return 0 === $this->amount;
    }

    public function isPositive(): bool
    {
        return $this->amount > 0;
    }

    public function isNegative(): bool
    {
        return $this->amount < 0;
    }

    public function compareTo(self $other): int
    {
        $this->assertSameCurrency($other);

        return $this->amount <=> $other->amount;
    }

    public function isGreaterThan(self $other): bool
    {
        return $this->compareTo($other) > 0;
    }

    public function isGreaterThanOrEqual(self $other): bool
    {
        return $this->compareTo($other) >= 0;
    }

    public function isLessThan(self $other): bool
    {
        return $this->compareTo($other) < 0;
    }

    public function equals(self $other): bool
    {
        return $this->currency === $other->currency && $this->amount === $other->amount;
    }

    public function min(self $other): self
    {
        return $this->isLessThan($other) ? $this : $other;
    }

    public function max(self $other): self
    {
        return $this->isGreaterThan($other) ? $this : $other;
    }

    public function format(string $locale): string
    {
        return $this->toBrick()->formatToLocale(str_replace('-', '_', $locale));
    }

    /**
     * @return array{amount: int, currency: string, decimal: string}
     */
    public function jsonSerialize(): array
    {
        return ['amount' => $this->amount, 'currency' => $this->currency, 'decimal' => $this->toDecimal()];
    }

    public function __toString(): string
    {
        return $this->currency.' '.$this->toDecimal();
    }

    private function assertSameCurrency(self $other): void
    {
        if ($this->currency !== $other->currency) {
            throw new \InvalidArgumentException(\sprintf('Currency mismatch: %s vs %s.', $this->currency, $other->currency));
        }
    }

    private static function normalizeCurrency(string $currency): string
    {
        return Currency::of(strtoupper($currency))->getCurrencyCode();
    }
}
