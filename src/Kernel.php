<?php

declare(strict_types=1);

namespace App;

use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\BundleInterface;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

class Kernel extends BaseKernel
{
    use MicroKernelTrait {
        configureContainer as private configureContainerFromTrait;
        registerBundles as private registerBundlesFromTrait;
        configureRoutes as private configureRoutesFromTrait;
    }

    /**
     * Core bundles from config/bundles.php plus merchant bundles from custom/bundles.php.
     *
     * @return iterable<BundleInterface>
     */
    public function registerBundles(): iterable
    {
        yield from $this->registerBundlesFromTrait();

        $customBundles = $this->getProjectDir().'/custom/bundles.php';
        if (!is_file($customBundles)) {
            return;
        }

        /** @var array<class-string<BundleInterface>, array<string, bool>> $contents */
        $contents = require $customBundles;
        foreach ($contents as $class => $envs) {
            if ($envs[$this->environment] ?? $envs['all'] ?? false) {
                yield new $class();
            }
        }
    }

    private function configureContainer(ContainerConfigurator $container): void
    {
        $this->configureContainerFromTrait($container);

        // The admin path must be known at compile time (routes and firewall patterns),
        // so it is read here instead of through an %env()% placeholder.
        $adminPath = trim((string) ($_SERVER['ADMIN_PATH'] ?? $_ENV['ADMIN_PATH'] ?? 'admin'), '/');
        if (1 !== preg_match('/^[a-zA-Z0-9_-]+$/', $adminPath)) {
            $adminPath = 'admin';
        }
        $container->parameters()->set('symfostore.admin_path', $adminPath);

        $customConfig = $this->getProjectDir().'/custom/config';
        if (is_dir($customConfig)) {
            $container->import($customConfig.'/{packages}/*.{php,yaml}');
            $container->import($customConfig.'/{services}.{php,yaml}');
        }
    }

    private function configureRoutes(RoutingConfigurator $routes): void
    {
        $customRoutes = $this->getProjectDir().'/custom/config/routes';
        if (is_dir($customRoutes)) {
            // Merchant routes are imported first so they can take precedence over core routes.
            $routes->import($customRoutes.'/*.{php,yaml}');
        }

        $this->configureRoutesFromTrait($routes);
    }
}
