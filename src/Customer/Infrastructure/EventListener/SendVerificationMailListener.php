<?php

declare(strict_types=1);

namespace App\Customer\Infrastructure\EventListener;

use App\Customer\Domain\Event\CustomerRegistered;
use App\Shared\Application\Mail\ShopMailer;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use SymfonyCasts\Bundle\VerifyEmail\VerifyEmailHelperInterface;

#[AsEventListener]
final readonly class SendVerificationMailListener
{
    public function __construct(
        private VerifyEmailHelperInterface $verifyEmailHelper,
        private ShopMailer $mailer,
    ) {
    }

    public function __invoke(CustomerRegistered $event): void
    {
        $signature = $this->verifyEmailHelper->generateSignature(
            'customer_verify_email.'.$event->locale,
            $event->customerId,
            $event->email,
            ['id' => $event->customerId],
        );

        $this->mailer->send(
            $event->email,
            'email.verify.subject',
            'customer/verify_email',
            ['signedUrl' => $signature->getSignedUrl(), 'expiresAtMessageKey' => $signature->getExpirationMessageKey(), 'expiresAtMessageData' => $signature->getExpirationMessageData()],
            $event->locale,
        );
    }
}
