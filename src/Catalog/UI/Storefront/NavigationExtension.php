<?php

declare(strict_types=1);

namespace App\Catalog\UI\Storefront;

use App\Catalog\Application\CategoryTree;
use Doctrine\DBAL\Exception;
use Twig\Attribute\AsTwigFunction;

final readonly class NavigationExtension
{
    public function __construct(private CategoryTree $tree)
    {
    }

    /**
     * @return list<array{id: string, name: string, slug: string, children: list<array{id: string, name: string, slug: string}>}>
     */
    #[AsTwigFunction('catalog_navigation')]
    public function navigation(string $locale): array
    {
        try {
            return $this->tree->navigation($locale);
        } catch (Exception) {
            return []; // not installed yet
        }
    }
}
