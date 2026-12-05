<?php

declare(strict_types=1);

namespace App\Payment\Domain;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A payment method offered at checkout, backed by a gateway adapter.
 * Display names come from the translation catalogue (payment_method.<code>.name).
 */
#[ORM\Entity]
#[ORM\Table(name: 'payment_method')]
#[UniqueEntity(fields: ['code'])]
class PaymentMethod implements \Stringable
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column]
    private bool $active = true;

    #[ORM\Column(type: 'integer')]
    private int $position = 0;

    public function __construct(
        #[ORM\Column(length: 50, unique: true)]
        #[Assert\NotBlank]
        #[Assert\Regex('/^[a-z0-9_]+$/')]
        private string $code = '',
        #[ORM\Column(length: 30)]
        #[Assert\NotBlank]
        private string $gateway = '',
    ) {
        $this->id = Uuid::v7();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function setCode(string $code): void
    {
        $this->code = $code;
    }

    public function getGateway(): string
    {
        return $this->gateway;
    }

    public function setGateway(string $gateway): void
    {
        $this->gateway = $gateway;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): void
    {
        $this->active = $active;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): void
    {
        $this->position = $position;
    }

    public function nameKey(): string
    {
        return 'payment_method.'.$this->code.'.name';
    }

    public function descriptionKey(): string
    {
        return 'payment_method.'.$this->code.'.description';
    }

    public function __toString(): string
    {
        return $this->code;
    }
}
