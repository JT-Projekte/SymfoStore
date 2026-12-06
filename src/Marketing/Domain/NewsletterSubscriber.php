<?php

declare(strict_types=1);

namespace App\Marketing\Domain;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Newsletter subscription with double opt-in and the consent record required to prove it
 * (art. 7 (1) GDPR, § 7 (2) UWG): consent text, source, sign-up and confirmation time.
 */
#[ORM\Entity]
#[ORM\Table(name: 'newsletter_subscriber')]
#[ORM\UniqueConstraint(name: 'uniq_newsletter_email', columns: ['email'])]
#[ORM\Index(name: 'idx_newsletter_token', columns: ['token'])]
class NewsletterSubscriber
{
    public const string PENDING = 'pending';
    public const string CONFIRMED = 'confirmed';
    public const string UNSUBSCRIBED = 'unsubscribed';

    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    private Uuid $id;

    #[ORM\Column(length: 14)]
    private string $status = self::PENDING;

    #[ORM\Column(length: 64)]
    private string $token;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $confirmedAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $unsubscribedAt = null;

    /** Shortened IP of the confirmation click (proof of the double opt-in). */
    #[ORM\Column(length: 45, nullable: true)]
    private ?string $confirmationIp = null;

    public function __construct(
        #[ORM\Column(length: 180)]
        private string $email,
        #[ORM\Column(length: 5)]
        private string $locale,
        /** Where the sign-up happened: footer, account, checkout. */
        #[ORM\Column(length: 20)]
        private string $source,
        /** The consent text the person agreed to (snapshot). */
        #[ORM\Column(type: 'text')]
        private string $consentText,
        #[ORM\Column(type: 'datetime_immutable')]
        private \DateTimeImmutable $subscribedAt,
    ) {
        $this->id = Uuid::v7();
        $this->email = mb_strtolower(trim($email));
        $this->token = bin2hex(random_bytes(32));
    }

    /**
     * Sign-up again after unsubscribing or for an unconfirmed address: new token, new consent.
     */
    public function resubscribe(string $locale, string $source, string $consentText, \DateTimeImmutable $now): void
    {
        $this->status = self::PENDING;
        $this->locale = $locale;
        $this->source = $source;
        $this->consentText = $consentText;
        $this->subscribedAt = $now;
        $this->confirmedAt = null;
        $this->unsubscribedAt = null;
        $this->token = bin2hex(random_bytes(32));
    }

    public function confirm(\DateTimeImmutable $now, ?string $anonymizedIp): void
    {
        if (self::PENDING !== $this->status) {
            return;
        }
        $this->status = self::CONFIRMED;
        $this->confirmedAt = $now;
        $this->confirmationIp = $anonymizedIp;
    }

    public function unsubscribe(\DateTimeImmutable $now): void
    {
        $this->status = self::UNSUBSCRIBED;
        $this->unsubscribedAt = $now;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function getSource(): string
    {
        return $this->source;
    }

    public function getConsentText(): string
    {
        return $this->consentText;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function isConfirmed(): bool
    {
        return self::CONFIRMED === $this->status;
    }

    public function getToken(): string
    {
        return $this->token;
    }

    public function getSubscribedAt(): \DateTimeImmutable
    {
        return $this->subscribedAt;
    }

    public function getConfirmedAt(): ?\DateTimeImmutable
    {
        return $this->confirmedAt;
    }

    public function getUnsubscribedAt(): ?\DateTimeImmutable
    {
        return $this->unsubscribedAt;
    }

    public function getConfirmationIp(): ?string
    {
        return $this->confirmationIp;
    }
}
