<?php

declare(strict_types=1);

namespace App\Admin\UI\Console;

use App\Admin\Domain\AdminRole;
use App\Admin\Domain\AdminUser;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[AsCommand('symfostore:admin:create', 'Creates an admin user (or resets password and 2FA of an existing one).')]
final readonly class CreateAdminCommand
{
    public function __construct(
        private EntityManagerInterface $em,
        private UserPasswordHasherInterface $hasher,
        private ValidatorInterface $validator,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument('E-mail address')]
        string $email,
        #[Argument('Display name')]
        string $name = 'Administrator',
        #[Option('Role: admin, shop_manager, support or warehouse')]
        string $role = 'admin',
    ): int {
        $adminRole = AdminRole::tryFrom('ROLE_'.strtoupper($role));
        if (null === $adminRole) {
            $io->error('Unknown role.');

            return Command::FAILURE;
        }
        if (\count($this->validator->validate($email, [new Assert\NotBlank(), new Assert\Email()])) > 0) {
            $io->error('Invalid e-mail address.');

            return Command::FAILURE;
        }

        $password = $io->askHidden('Password (min. 12 characters)', static function (?string $value): string {
            if (null === $value || mb_strlen($value) < 12) {
                throw new \RuntimeException('The password must have at least 12 characters.');
            }

            return $value;
        });

        $user = $this->em->getRepository(AdminUser::class)->findOneBy(['email' => mb_strtolower($email)]);
        if (null === $user) {
            $user = new AdminUser($email, $name, [$adminRole]);
            $this->em->persist($user);
        } else {
            $user->setAdminRoles([$adminRole]);
            $user->resetTotp();
            $user->setActive(true);
        }
        $user->setPassword($this->hasher->hashPassword($user, (string) $password));
        $this->em->flush();

        $io->success(\sprintf('Admin "%s" saved. Two-factor authentication is set up on first login.', $user->getEmail()));

        return Command::SUCCESS;
    }
}
