<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Customer\Domain\Customer;
use App\Settings\Application\Demo\DemoDataLoader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Mailer\Messenger\SendEmailMessage;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;
use Symfony\Component\Mime\Email;

final class CustomerAuthTest extends WebTestCase
{
    public function testRegistrationRequiresDoubleOptIn(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $crawler = $client->request('GET', '/registrieren');
        self::assertResponseIsSuccessful();

        $form = $crawler->filter('form[name="registration"]')->form([
            'registration[firstName]' => 'Erika',
            'registration[lastName]' => 'Muster',
            'registration[email]' => 'Erika.Neu@Example.com',
            'registration[plainPassword][first]' => 'sehr-sicheres-passwort',
            'registration[plainPassword][second]' => 'sehr-sicheres-passwort',
            'registration[acceptPrivacy]' => true,
        ]);
        $client->submit($form);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main', 'Erika.Neu@Example.com');

        // The confirmation mail is queued on the async transport (read it before the next request resets the transport).
        $email = $this->lastQueuedEmail();
        self::assertSame('erika.neu@example.com', $email->getTo()[0]->getAddress());
        self::assertStringContainsString('bestätigen', (string) $email->getSubject());
        self::assertSame(1, preg_match('#href="(http[^"]+/registrieren/bestaetigen[^"]+)"#', (string) $email->getHtmlBody(), $match));

        // Not verified yet → login is refused.
        $this->login($client, 'erika.neu@example.com', 'sehr-sicheres-passwort');
        $client->followRedirect();
        self::assertSelectorTextContains('main', 'bestätigen Sie zuerst');

        $client->request('GET', html_entity_decode($match[1]));
        self::assertResponseRedirects('/anmelden');
        $client->followRedirect();
        self::assertSelectorTextContains('main', 'E-Mail-Adresse ist bestätigt');

        $this->login($client, 'erika.neu@example.com', 'sehr-sicheres-passwort');
        self::assertResponseRedirects('/konto');
        $client->followRedirect();
        self::assertSelectorTextContains('main', 'Hallo Erika');
    }

    public function testRegistrationValidatesInput(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $crawler = $client->request('GET', '/registrieren');
        $client->submit($crawler->filter('form[name="registration"]')->form([
            'registration[firstName]' => 'Max',
            'registration[lastName]' => 'Dup',
            'registration[email]' => DemoDataLoader::CUSTOMER_EMAIL,
            'registration[plainPassword][first]' => 'kurz',
            'registration[plainPassword][second]' => 'kurz',
        ]));

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('main', 'bereits ein Konto');
        self::assertSelectorTextContains('main', 'Datenschutzerklärung');
    }

    public function testLoginLogoutAndAccountPages(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $client->request('GET', '/konto');
        self::assertResponseRedirects();

        $this->login($client, DemoDataLoader::CUSTOMER_EMAIL, DemoDataLoader::CUSTOMER_PASSWORD);
        $client->followRedirect();
        self::assertSelectorTextContains('main', 'Max Mustermann');

        $crawler = $client->request('GET', '/konto/profil');
        self::assertResponseIsSuccessful();
        $client->submit($crawler->filter('main form')->form(['profile[firstName]' => 'Moritz']));
        self::assertResponseRedirects('/konto/profil');
        $client->followRedirect();
        self::assertSelectorTextContains('main', 'gespeichert');

        $client->request('GET', '/en/account');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main', 'Hello Moritz');

        $client->request('GET', '/logout');
        $client->request('GET', '/konto');
        self::assertResponseRedirects();
    }

    public function testWrongPasswordShowsGenericError(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $this->login($client, DemoDataLoader::CUSTOMER_EMAIL, 'falsch');
        $client->followRedirect();
        self::assertSelectorExists('[role="alert"]');
    }

    public function testPasswordResetFlow(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $crawler = $client->request('GET', '/passwort-vergessen');
        $client->submit($crawler->filter('main form')->form(['form[email]' => DemoDataLoader::CUSTOMER_EMAIL]));
        self::assertResponseRedirects('/passwort-vergessen/gesendet');

        $email = $this->lastQueuedEmail();
        self::assertSame(1, preg_match('#href="https?://[^/]+(/passwort-zuruecksetzen/[^"]+)"#', (string) $email->getHtmlBody(), $match), (string) $email->getHtmlBody());

        $client->request('GET', $match[1]);
        self::assertResponseRedirects('/passwort-zuruecksetzen');
        $crawler = $client->followRedirect();
        $client->submit($crawler->filter('main form')->form([
            'change_password[plainPassword][first]' => 'ein-neues-passwort',
            'change_password[plainPassword][second]' => 'ein-neues-passwort',
        ]));
        self::assertResponseRedirects('/anmelden');

        $this->login($client, DemoDataLoader::CUSTOMER_EMAIL, 'ein-neues-passwort');
        self::assertResponseRedirects('/konto');

        // Unknown addresses behave identically (no account enumeration).
        $crawler = $client->request('GET', '/passwort-vergessen');
        $client->submit($crawler->filter('main form')->form(['form[email]' => 'niemand@example.com']));
        self::assertResponseRedirects('/passwort-vergessen/gesendet');
    }

    public function testDeletedCustomersCannotLogIn(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $customer = $em->getRepository(Customer::class)->findOneBy(['email' => DemoDataLoader::CUSTOMER_EMAIL]);
        self::assertInstanceOf(Customer::class, $customer);
        $customer->softDelete(new \DateTimeImmutable());
        $em->flush();

        $this->login($client, DemoDataLoader::CUSTOMER_EMAIL, DemoDataLoader::CUSTOMER_PASSWORD);
        self::assertResponseRedirects('/anmelden');
    }

    private function login(KernelBrowser $client, string $email, string $password): void
    {
        $crawler = $client->request('GET', '/anmelden');
        $client->submit($crawler->filter('main form')->form(['email' => $email, 'password' => $password]));
    }

    private function lastQueuedEmail(): Email
    {
        $transport = self::getContainer()->get('messenger.transport.async');
        self::assertInstanceOf(InMemoryTransport::class, $transport);
        $messages = array_values(array_filter(
            array_map(static fn (Envelope $envelope): object => $envelope->getMessage(), $transport->getSent()),
            static fn (object $message): bool => $message instanceof SendEmailMessage,
        ));
        self::assertNotEmpty($messages, 'No email was queued.');
        $email = end($messages)->getMessage();
        self::assertInstanceOf(Email::class, $email);
        // Templated mails are rendered by the worker; render here like the worker would.
        if (null === $email->getHtmlBody()) {
            self::getContainer()->get('twig.mime_body_renderer')->render($email);
        }

        return $email;
    }
}
