<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Admin\Domain\AdminRole;
use App\Admin\Domain\AdminUser;
use App\Settings\Application\Demo\DemoDataLoader;
use Doctrine\ORM\EntityManagerInterface;
use OTPHP\TOTP;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

trait AdminTestTrait
{
    private const string TEST_TOTP_SECRET = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';

    /**
     * Logs in through the real login form + TOTP step.
     *
     * @param list<AdminRole> $roles
     */
    private function loginAdmin(KernelBrowser $client, array $roles = [AdminRole::Admin]): AdminUser
    {
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $email = AdminRole::Admin === $roles[0] ? DemoDataLoader::ADMIN_EMAIL : strtolower($roles[0]->name).'@example.com';
        $user = $em->getRepository(AdminUser::class)->findOneBy(['email' => $email]);
        if (!$user instanceof AdminUser) {
            $user = new AdminUser($email, $roles[0]->name, $roles);
            $user->setPassword(self::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($user, DemoDataLoader::ADMIN_PASSWORD));
            $em->persist($user);
        }
        $user->beginTotpEnrolment(self::TEST_TOTP_SECRET);
        $user->confirmTotp(new \DateTimeImmutable());
        $em->flush();

        $crawler = $client->request('GET', '/admin/login');
        $client->submit($crawler->filter('form')->form(['_username' => $email, '_password' => DemoDataLoader::ADMIN_PASSWORD]));
        self::assertResponseRedirects('/admin');
        // The second factor is requested on the first protected page.
        $client->followRedirect();
        self::assertResponseRedirects('/admin/2fa');
        $crawler = $client->followRedirect();
        $client->submit($crawler->filter('form')->form(['_auth_code' => TOTP::createFromSecret(self::TEST_TOTP_SECRET)->now()]));
        self::assertResponseRedirects();
        $client->followRedirect();
        self::assertResponseIsSuccessful();

        return $user;
    }
}
