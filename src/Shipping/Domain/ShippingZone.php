<?php

declare(strict_types=1);

namespace App\Shipping\Domain;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'shipping_zone')]
class ShippingZone implements \Stringable
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    private string $name;

    /** @var list<string> ISO 3166-1 alpha-2 */
    #[ORM\Column(type: 'json')]
    #[Assert\Count(min: 1)]
    #[Assert\All([new Assert\Country()])]
    private array $countries;

    #[ORM\Column(type: 'integer')]
    private int $position = 0;

    /**
     * @param list<string> $countries
     */
    public function __construct(string $name = '', array $countries = [])
    {
        $this->id = Uuid::v7();
        $this->name = $name;
        $this->countries = array_values(array_unique(array_map(strtoupper(...), $countries)));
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

    /**
     * @return list<string>
     */
    public function getCountries(): array
    {
        return $this->countries;
    }

    /**
     * @param list<string> $countries
     */
    public function setCountries(array $countries): void
    {
        $this->countries = array_values(array_unique(array_map(strtoupper(...), $countries)));
    }

    public function covers(string $countryCode): bool
    {
        return \in_array(strtoupper($countryCode), $this->countries, true);
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): void
    {
        $this->position = $position;
    }

    public function __toString(): string
    {
        return $this->name;
    }
}
