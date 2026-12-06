<?php

declare(strict_types=1);

namespace App\Marketing\Application;

use App\Marketing\Application\Message\SyncNewsletterSubscriber;
use App\Marketing\Domain\NewsletterSubscriber;
use App\Shared\Application\Mail\ShopMailer;
use App\Shared\Infrastructure\Logging\IpAnonymizingProcessor;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Newsletter with double opt-in. Unconfirmed sign-ups are deleted after 7 days.
 */
final readonly class Newsletter
{
    public const int UNCONFIRMED_DAYS = 7;

    public function __construct(
        private EntityManagerInterface $em,
        private ShopMailer $mailer,
        private TranslatorInterface $translator,
        private UrlGeneratorInterface $urls,
        private MessageBusInterface $bus,
        private ClockInterface $clock,
    ) {
    }

    public function subscribe(string $email, string $locale, string $source): void
    {
        $now = $this->clock->now();
        $consent = $this->translator->trans('newsletter.consent', [], 'messages', $locale);
        $subscriber = $this->find($email);
        if ($subscriber instanceof NewsletterSubscriber && $subscriber->isConfirmed()) {
            return; // already subscribed – no mail, no hint (no account enumeration)
        }
        if ($subscriber instanceof NewsletterSubscriber) {
            $subscriber->resubscribe($locale, $source, $consent, $now);
        } else {
            $subscriber = new NewsletterSubscriber($email, $locale, $source, $consent, $now);
            $this->em->persist($subscriber);
        }
        $this->em->flush();

        $this->mailer->send($subscriber->getEmail(), 'email.newsletter.confirm.subject', 'newsletter/confirm', [
            'confirmUrl' => $this->urls->generate('newsletter_confirm', ['token' => $subscriber->getToken(), '_locale' => $locale], UrlGeneratorInterface::ABSOLUTE_URL),
        ], $locale);
    }

    public function confirm(string $token, ?string $ip): ?NewsletterSubscriber
    {
        $subscriber = $this->em->getRepository(NewsletterSubscriber::class)->findOneBy(['token' => $token, 'status' => NewsletterSubscriber::PENDING]);
        if (!$subscriber instanceof NewsletterSubscriber || $subscriber->getSubscribedAt() < $this->clock->now()->modify('-'.self::UNCONFIRMED_DAYS.' days')) {
            return null;
        }
        $subscriber->confirm($this->clock->now(), null === $ip ? null : IpAnonymizingProcessor::anonymize($ip));
        $this->em->flush();
        $this->bus->dispatch(new SyncNewsletterSubscriber($subscriber->getId()->toRfc4122()));

        return $subscriber;
    }

    public function unsubscribeByToken(string $token): bool
    {
        $subscriber = $this->em->getRepository(NewsletterSubscriber::class)->findOneBy(['token' => $token]);

        return $subscriber instanceof NewsletterSubscriber && $this->unsubscribe($subscriber);
    }

    public function unsubscribe(NewsletterSubscriber $subscriber): bool
    {
        if (NewsletterSubscriber::UNSUBSCRIBED === $subscriber->getStatus()) {
            return true;
        }
        $wasConfirmed = $subscriber->isConfirmed();
        $subscriber->unsubscribe($this->clock->now());
        $this->em->flush();
        if ($wasConfirmed) {
            $this->bus->dispatch(new SyncNewsletterSubscriber($subscriber->getId()->toRfc4122()));
        }

        return true;
    }

    public function find(string $email): ?NewsletterSubscriber
    {
        return $this->em->getRepository(NewsletterSubscriber::class)->findOneBy(['email' => mb_strtolower(trim($email))]);
    }

    /**
     * Removes unconfirmed sign-ups after 7 days (data minimisation).
     */
    public function purgeUnconfirmed(): int
    {
        return (int) $this->em->createQueryBuilder()->delete(NewsletterSubscriber::class, 's')
            ->where('s.status = :pending')->andWhere('s.subscribedAt < :limit')
            ->setParameter('pending', NewsletterSubscriber::PENDING)
            ->setParameter('limit', $this->clock->now()->modify('-'.self::UNCONFIRMED_DAYS.' days'))
            ->getQuery()->execute();
    }
}
