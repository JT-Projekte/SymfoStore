<?php

declare(strict_types=1);

namespace App\Admin\Domain;

use App\Shared\Domain\Timestampable;
use App\Shared\Domain\TimestampableTrait;
use Doctrine\ORM\Mapping as ORM;
use Scheb\TwoFactorBundle\Model\Totp\TotpConfiguration;
use Scheb\TwoFactorBundle\Model\Totp\TotpConfigurationInterface;
use Scheb\TwoFactorBundle\Model\Totp\TwoFactorInterface;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'admin_user')]
#[UniqueEntity(fields: ['email'])]
class AdminUser implements UserInterface, PasswordAuthenticatedUserInterface, TwoFactorInterface, Timestampable, \Stringable
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 180, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Email]
    private string $email;

    #[ORM\Column]
    private string $password = '';

    /** @var list<string> */
    #[ORM\Column(type: 'json')]
    private array $roles;

    #[ORM\Column]
    private bool $active = true;

    #[ORM\Column(length: 5)]
    private string $locale = 'de';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $totpSecret = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $totpConfirmedAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $lastLoginAt = null;

    /**
     * @param list<AdminRole> $roles
     */
    public function __construct(
        string $email,
        #[ORM\Column(length: 120)]
        #[Assert\NotBlank]
        private string $name,
        array $roles,
    ) {
        $this->id = Uuid::v7();
        $this->email = mb_strtolower(trim($email));
        $this->setAdminRoles($roles);
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): void
    {
        $this->email = mb_strtolower(trim($email));
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getUserIdentifier(): string
    {
        return '' !== $this->email ? $this->email : throw new \LogicException('Admin user without email.');
    }

    /**
     * @return list<string>
     */
    public function getRoles(): array
    {
        return array_values(array_unique([...$this->roles, 'ROLE_BACKOFFICE']));
    }

    /**
     * @return list<AdminRole>
     */
    public function getAdminRoles(): array
    {
        return array_values(array_filter(array_map(AdminRole::tryFrom(...), $this->roles)));
    }

    /**
     * @param list<AdminRole> $roles
     */
    public function setAdminRoles(array $roles): void
    {
        $this->roles = array_values(array_unique(array_map(static fn (AdminRole $r): string => $r->value, $roles)));
    }

    /**
     * Raw role strings, used by the admin form.
     *
     * @return list<string>
     */
    public function getRoleNames(): array
    {
        return $this->roles;
    }

    /**
     * @param list<string> $roles
     */
    public function setRoleNames(array $roles): void
    {
        $this->setAdminRoles(array_values(array_filter(array_map(AdminRole::tryFrom(...), $roles))));
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $hashedPassword): void
    {
        $this->password = $hashedPassword;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): void
    {
        $this->active = $active;
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function setLocale(string $locale): void
    {
        $this->locale = $locale;
    }

    public function eraseCredentials(): void
    {
    }

    // --- TOTP two-factor authentication (mandatory for every admin) ---

    public function isTotpAuthenticationEnabled(): bool
    {
        return null !== $this->totpSecret && $this->totpConfirmedAt instanceof \DateTimeImmutable;
    }

    public function getTotpAuthenticationUsername(): string
    {
        return $this->email;
    }

    public function getTotpAuthenticationConfiguration(): ?TotpConfigurationInterface
    {
        return null === $this->totpSecret ? null : new TotpConfiguration($this->totpSecret, TotpConfiguration::ALGORITHM_SHA1, 30, 6);
    }

    public function hasTotpSecret(): bool
    {
        return null !== $this->totpSecret;
    }

    /**
     * Starts (or restarts) enrolment: the secret is stored but 2FA is only active once confirmed.
     */
    public function beginTotpEnrolment(string $secret): void
    {
        $this->totpSecret = $secret;
        $this->totpConfirmedAt = null;
    }

    public function confirmTotp(\DateTimeImmutable $now): void
    {
        if (null === $this->totpSecret) {
            throw new \LogicException('No TOTP secret to confirm.');
        }
        $this->totpConfirmedAt = $now;
    }

    public function resetTotp(): void
    {
        $this->totpSecret = null;
        $this->totpConfirmedAt = null;
    }

    public function getLastLoginAt(): ?\DateTimeImmutable
    {
        return $this->lastLoginAt;
    }

    public function recordLogin(\DateTimeImmutable $now): void
    {
        $this->lastLoginAt = $now;
    }

    public function __toString(): string
    {
        return $this->name.' <'.$this->email.'>';
    }
}
