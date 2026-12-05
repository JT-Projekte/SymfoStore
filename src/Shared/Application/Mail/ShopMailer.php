<?php

declare(strict_types=1);

namespace App\Shared\Application\Mail;

use App\Settings\Application\ShopSettingsProvider;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Part\DataPart;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Sends transactional mails rendered from Twig templates in templates/email/.
 * Mailer::send() dispatches a SendEmailMessage, which is routed to the async transport.
 */
final readonly class ShopMailer
{
    public function __construct(
        private MailerInterface $mailer,
        private ShopSettingsProvider $settings,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @param array<string, mixed>              $context
     * @param array<string, mixed>              $subjectParameters
     * @param list<array{0: string, 1: string}> $attachments       [contents, filename] pairs (PDF)
     */
    public function send(
        string $to,
        string $subjectKey,
        string $template,
        array $context,
        string $locale,
        array $subjectParameters = [],
        array $attachments = [],
        ?string $toName = null,
    ): void {
        $settings = $this->settings->get();
        $subject = $this->translator->trans($subjectKey, ['shop' => $settings->shopName] + $subjectParameters, 'messages', $locale);

        $email = (new TemplatedEmail())
            ->from(new Address($settings->mailSenderAddress, $settings->mailSenderName))
            ->replyTo(new Address($settings->contactEmail, $settings->shopName))
            ->to(new Address($to, $toName ?? ''))
            ->subject($subject)
            ->htmlTemplate('email/'.$template.'.html.twig')
            ->textTemplate('email/'.$template.'.txt.twig')
            ->locale($locale)
            ->context($context + ['shop' => $settings, 'subject' => $subject, 'locale' => $locale]);

        foreach ($attachments as [$contents, $filename]) {
            $email->addPart(new DataPart($contents, $filename, 'application/pdf'));
        }

        $this->mailer->send($email);
    }
}
