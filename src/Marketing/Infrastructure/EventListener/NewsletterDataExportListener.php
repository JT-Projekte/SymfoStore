<?php

declare(strict_types=1);

namespace App\Marketing\Infrastructure\EventListener;

use App\Customer\Application\CustomerDataExportEvent;
use App\Marketing\Application\Newsletter;
use App\Marketing\Domain\NewsletterSubscriber;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener]
final readonly class NewsletterDataExportListener
{
    public function __construct(private Newsletter $newsletter)
    {
    }

    public function __invoke(CustomerDataExportEvent $event): void
    {
        $subscriber = $this->newsletter->find($event->customer->getEmail());
        $event->data['newsletter'] = $subscriber instanceof NewsletterSubscriber ? [
            'status' => $subscriber->getStatus(),
            'subscribedAt' => $subscriber->getSubscribedAt()->format(\DATE_ATOM),
            'confirmedAt' => $subscriber->getConfirmedAt()?->format(\DATE_ATOM),
            'consent' => $subscriber->getConsentText(),
        ] : null;
    }
}
