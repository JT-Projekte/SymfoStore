<?php

declare(strict_types=1);

namespace App\Fixtures;

use App\Settings\Application\Demo\DemoDataLoader;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/**
 * bin/console doctrine:fixtures:load – loads the demo shop.
 */
final class DemoFixtures extends Fixture
{
    public function __construct(private readonly DemoDataLoader $loader)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $this->loader->load();
    }
}
