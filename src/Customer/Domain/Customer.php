<?php

declare(strict_types=1);

namespace App\Customer\Domain;

use App\Customer\Domain\Event\CustomerRegistered;
use App\Customer\Domain\Event\CustomerVerified;
use App\Shared\Domain\Event\RecordsDomainEvents;
use App\Shared\Domain\Event\RecordsDomainEventsTrait;
use App\Shared\Domain\SoftDeletable;
use App\Shared\Domain\SoftDeletableTrait;
use App\Shared\Domain\Timestampable;
use App\Shared\Domain\TimestampableTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'customer')]
#[ORM\UniqueConstraint(name: 'uniq_customer_email', columns: ['email'])]
class Customer implements UserInterface, PasswordAuthenticatedUserInterface, Timestampable, SoftDeletable, RecordsDomainEvents, \Stringable
{
    use RecordsDomainEventsTrait;
    use SoftDeletableTrait;
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 180)]
    private string $email;

    #[ORM\Column]
    private string $password = '';

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $salutation = null;

    #[ORM\ManyToOne(targetEntity: CustomerGroup::class)]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?CustomerGroup $group = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $verifiedAt = null;

    #[ORM\Column]
    private bool $newsletterOptIn = false;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $newsletterOptInAt = null;

    #[ORM\Column(length: 45, nullable: true)]
    private ?string $newsletterOptInIp = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $lastLoginAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $deletionRequestedAt = null;

    /** @var Collection<int, Address> */
    #[ORM\OneToMany(targetEntity: Address::class, mappedBy: 'customer', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $addresses;

    public function __construct(
        string $email,
        #[ORM\Column(length: 100)]
        private string $firstName,
        #[ORM\Column(length: 100)]
        private string $lastName,
        #[ORM\Column(length: 5)]
        private string $locale = 'de',
    ) {
        $this->id = Uuid::v7();
        $this->email = self::normalizeEmail($email);
        $this->addresses = new ArrayCollection();
    }

    public static function register(string $email, string $firstName, string $lastName, string $hashedPassword, string $locale): self
    {
        $customer = new self($email, $firstName, $lastName, $locale);
        $customer->password = $hashedPassword;
        $customer->recordEvent(new CustomerRegistered($customer->id->toRfc4122(), $customer->email, $locale));

        return $customer;
    }

    public static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function changeEmail(string $email): void
    {
        $this->email = self::normalizeEmail($email);
    }

    public function getUserIdentifier(): string
    {
        return '' !== $this->email ? $this->email : throw new \LogicException('Customer without email.');
    }

    /**
     * @return list<string>
     */
    public function getRoles(): array
    {
        return ['ROLE_CUSTOMER'];
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $hashedPassword): void
    {
        $this->password = $hashedPassword;
    }

    public function eraseCredentials(): void
    {
    }

    public function getSalutation(): ?string
    {
        return $this->salutation;
    }

    public function setSalutation(?string $salutation): void
    {
        $this->salutation = $salutation;
    }

    public function getFirstName(): string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): void
    {
        $this->firstName = $firstName;
    }

    public function getLastName(): string
    {
        return $this->lastName;
    }

    public function setLastName(string $lastName): void
    {
        $this->lastName = $lastName;
    }

    public function getFullName(): string
    {
        return trim($this->firstName.' '.$this->lastName);
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function setLocale(string $locale): void
    {
        $this->locale = $locale;
    }

    public function getGroup(): ?CustomerGroup
    {
        return $this->group;
    }

    public function setGroup(?CustomerGroup $group): void
    {
        $this->group = $group;
    }

    public function isVerified(): bool
    {
        return $this->verifiedAt instanceof \DateTimeImmutable;
    }

    public function getVerifiedAt(): ?\DateTimeImmutable
    {
        return $this->verifiedAt;
    }

    public function markVerified(\DateTimeImmutable $now): void
    {
        if ($this->verifiedAt instanceof \DateTimeImmutable) {
            return;
        }
        $this->verifiedAt = $now;
        $this->recordEvent(new CustomerVerified($this->id->toRfc4122(), $this->email));
    }

    public function isNewsletterOptIn(): bool
    {
        return $this->newsletterOptIn;
    }

    public function getNewsletterOptInAt(): ?\DateTimeImmutable
    {
        return $this->newsletterOptInAt;
    }

    public function getNewsletterOptInIp(): ?string
    {
        return $this->newsletterOptInIp;
    }

    /**
     * Records a confirmed (double opt-in) newsletter consent with timestamp and anonymised IP.
     */
    public function optInToNewsletter(\DateTimeImmutable $now, ?string $anonymizedIp): void
    {
        $this->newsletterOptIn = true;
        $this->newsletterOptInAt = $now;
        $this->newsletterOptInIp = $anonymizedIp;
    }

    public function optOutOfNewsletter(): void
    {
        $this->newsletterOptIn = false;
    }

    public function getLastLoginAt(): ?\DateTimeImmutable
    {
        return $this->lastLoginAt;
    }

    public function recordLogin(\DateTimeImmutable $now): void
    {
        $this->lastLoginAt = $now;
    }

    public function getDeletionRequestedAt(): ?\DateTimeImmutable
    {
        return $this->deletionRequestedAt;
    }

    public function requestDeletion(\DateTimeImmutable $now): void
    {
        $this->deletionRequestedAt ??= $now;
    }

    /**
     * @return Collection<int, Address>
     */
    public function getAddresses(): Collection
    {
        return $this->addresses;
    }

    public function addAddress(Address $address): void
    {
        if (!$this->addresses->contains($address)) {
            $this->addresses->add($address);
        }
    }

    public function removeAddress(Address $address): void
    {
        $this->addresses->removeElement($address);
    }

    public function getDefaultBillingAddress(): ?Address
    {
        foreach ($this->addresses as $address) {
            if ($address->isDefaultBilling()) {
                return $address;
            }
        }

        return $this->addresses->first() ?: null;
    }

    public function getDefaultShippingAddress(): ?Address
    {
        foreach ($this->addresses as $address) {
            if ($address->isDefaultShipping()) {
                return $address;
            }
        }

        return $this->getDefaultBillingAddress();
    }

    public function __toString(): string
    {
        return $this->getFullName().' <'.$this->email.'>';
    }
}
