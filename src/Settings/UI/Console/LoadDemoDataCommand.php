<?php

declare(strict_types=1);

namespace App\Settings\UI\Console;

use App\Catalog\Domain\Product;
use App\Settings\Application\Demo\DemoDataLoader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand('symfostore:demo:load', 'Loads the demo shop (products, categories, demo admin and customer).')]
final readonly class LoadDemoDataCommand
{
    public function __construct(
        private DemoDataLoader $loader,
        private EntityManagerInterface $em,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option('Only load if the catalog is empty (idempotent, for container entrypoints).')]
        bool $ifEmpty = false,
    ): int {
        if (null !== $this->em->getRepository(Product::class)->findOneBy([])) {
            if ($ifEmpty) {
                $io->note('Catalog is not empty – skipping demo data.');

                return Command::SUCCESS;
            }
            $io->error('The catalog already contains products. Demo data can only be loaded into an empty shop.');

            return Command::FAILURE;
        }

        $this->loader->load(true, static fn (string $step) => $io->writeln('  · '.$step, SymfonyStyle::VERBOSITY_VERBOSE));
        $io->success(\sprintf('Demo data loaded. Admin: %s / %s – customer: %s / %s', DemoDataLoader::ADMIN_EMAIL, DemoDataLoader::ADMIN_PASSWORD, DemoDataLoader::CUSTOMER_EMAIL, DemoDataLoader::CUSTOMER_PASSWORD));

        return Command::SUCCESS;
    }
}
