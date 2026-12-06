<?php

declare(strict_types=1);

namespace App\Marketing\Infrastructure\Messenger;

use App\Marketing\Application\Message\SyncNewsletterSubscriber;
use App\Marketing\Application\NewsletterProvider;
use App\Marketing\Domain\NewsletterSubscriber;
use App\Marketing\Infrastructure\Newsletter\NewsletterProviderFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Uid\Uuid;

/**
 * Pushes the current state to the newsletter tool (retried by Messenger on failure).
 */
#[AsMessageHandler]
final readonly class SyncNewsletterSubscriberHandler
{
    public function __construct(
        private EntityManagerInterface $em,
        private NewsletterProviderFactory $providers,
    ) {
    }

    public function __invoke(SyncNewsletterSubscriber $message): void
    {
        $provider = $this->providers->provider();
        $subscriber = $this->em->find(NewsletterSubscriber::class, Uuid::fromString($message->subscriberId));
        if (!$provider instanceof NewsletterProvider || !$subscriber instanceof NewsletterSubscriber) {
            return;
        }
        if ($subscriber->isConfirmed()) {
            $provider->subscribe($subscriber->getEmail(), $subscriber->getLocale());
        } elseif (NewsletterSubscriber::UNSUBSCRIBED === $subscriber->getStatus()) {
            $provider->unsubscribe($subscriber->getEmail());
        }
    }
}
