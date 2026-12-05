<?php

declare(strict_types=1);

namespace App\Customer\Domain;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'customer_group')]
#[UniqueEntity(fields: ['code'])]
class CustomerGroup implements \Stringable
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    public function __construct(
        #[ORM\Column(length: 50, unique: true)]
        #[Assert\NotBlank]
        #[Assert\Regex('/^[a-z0-9_-]+$/')]
        private string $code,
        #[ORM\Column(length: 120)]
        #[Assert\NotBlank]
        private string $name,
        /** B2B groups see net prices. */
        #[ORM\Column]
        private bool $displayNetPrices = false,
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

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function isDisplayNetPrices(): bool
    {
        return $this->displayNetPrices;
    }

    public function setDisplayNetPrices(bool $displayNetPrices): void
    {
        $this->displayNetPrices = $displayNetPrices;
    }

    public function __toString(): string
    {
        return $this->name;
    }
}
