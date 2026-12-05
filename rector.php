<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;

return RectorConfig::configure()
    ->withImportNames(importShortClasses: false, removeUnusedImports: true)
    ->withPaths([__DIR__.'/src', __DIR__.'/tests', __DIR__.'/fixtures'])
    ->withPhpSets(php83: true)
    ->withPreparedSets(deadCode: true, codeQuality: true, typeDeclarations: true)
    ->withAttributesSets(symfony: true, doctrine: true, phpunit: true)
    ->withSkip([
        // Entities keep explicit getters/setters for forms and the admin.
        Rector\CodeQuality\Rector\Class_\InlineConstructorDefaultToPropertyRector::class,
        // Promotion would move Doctrine mapping attributes into constructors.
        Rector\Php80\Rector\Class_\ClassPropertyAssignToConstructorPromotionRector::class => [__DIR__.'/src/*/Domain/*'],
    ]);
