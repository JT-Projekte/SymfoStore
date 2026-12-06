<?php

declare(strict_types=1);

namespace App\System\UI\Console;

use App\System\Application\InstallData;
use App\System\Application\Installer;
use App\System\Application\Requirements;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[AsCommand(name: 'symfostore:install', description: 'Installs SymfoStore: database schema, defaults, settings and the first admin')]
final readonly class InstallCommand
{
    public function __construct(
        private Installer $installer,
        private Requirements $requirements,
        private ValidatorInterface $validator,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        InputInterface $input,
        #[Option('Shop name')]
        ?string $shopName = null,
        #[Option('Company name (imprint, invoices)')]
        ?string $company = null,
        #[Option('Contact e-mail address of the shop')]
        ?string $email = null,
        #[Option('E-mail address of the first admin')]
        ?string $adminEmail = null,
        #[Option('Name of the first admin')]
        string $adminName = 'Administrator',
        #[Option('Password of the first admin (prompted if omitted)')]
        ?string $adminPassword = null,
        #[Option('Small business according to § 19 UStG')]
        bool $smallBusiness = false,
        #[Option('Load the demo catalog')]
        bool $demo = false,
        #[Option('Only migrate an existing installation, otherwise point to the web installer (container start)')]
        bool $upgradeOnly = false,
    ): int {
        $io->title('SymfoStore installation');

        $checks = $this->requirements->check();
        $io->table(['', 'Requirement', 'Note'], array_map(static fn (array $c): array => [$c['ok'] ? '<info>✔</info>' : '<error>✖</error>', $c['label'], $c['ok'] ? '' : $c['hint']], $checks));
        if (!$this->requirements->allMet($checks)) {
            if (!$upgradeOnly) {
                $io->error('Please fix the requirements above.');

                return Command::FAILURE;
            }
            $io->warning('Some requirements are not met (see above).');
        }
        if (!$this->installer->isDatabaseReachable()) {
            $io->error('The database is not reachable. Check DATABASE_URL in .env.local.');

            return Command::FAILURE;
        }

        if ($this->installer->isInstalled()) {
            $io->text('Already installed – applying migrations and missing defaults.');
            $this->installer->migrate();
            $io->success('Up to date.');

            return Command::SUCCESS;
        }
        if ($upgradeOnly) {
            $this->installer->migrate();
            $io->note('Not installed yet: open https://<your-shop>/install or run symfostore:install.');

            return Command::SUCCESS;
        }

        $data = new InstallData();
        $data->shopName = $shopName ?? (string) $io->ask('Shop name', 'SymfoStore');
        $data->companyName = $company ?? (string) $io->ask('Company name');
        $data->contactEmail = $email ?? (string) $io->ask('Contact e-mail address');
        $data->adminEmail = $adminEmail ?? (string) $io->ask('Admin e-mail address', $data->contactEmail);
        $data->adminName = $adminName;
        $generated = null;
        if (null === $adminPassword && !$input->isInteractive()) {
            $adminPassword = $generated = rtrim(strtr(base64_encode(random_bytes(15)), '+/', '-_'), '=');
        }
        $data->adminPassword = $adminPassword ?? (string) $io->askHidden('Admin password (min. 12 characters)');
        $data->smallBusiness = $smallBusiness;
        $data->demoData = $demo;

        $violations = $this->validator->validate($data);
        if (\count($violations) > 0) {
            foreach ($violations as $violation) {
                $io->error($violation->getPropertyPath().': '.$violation->getMessage());
            }

            return Command::FAILURE;
        }

        $admin = $this->installer->install($data, static fn (string $step) => $io->text('→ '.$step));
        $io->success(\sprintf('Installed. Log in as %s – two-factor authentication is set up on first login.', $admin->getEmail()));
        if (null !== $generated) {
            $io->warning('Generated admin password (shown once): '.$generated);
        }

        return Command::SUCCESS;
    }
}
