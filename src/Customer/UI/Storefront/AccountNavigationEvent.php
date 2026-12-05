<?php

declare(strict_types=1);

namespace App\Customer\UI\Storefront;

/**
 * Extension point: add customer account menu entries.
 */
final class AccountNavigationEvent
{
    /**
     * @param list<array{route: string, label: string, position: int}> $items
     */
    public function __construct(public array $items)
    {
    }

    public function add(string $route, string $label, int $position = 50): void
    {
        $this->items[] = ['route' => $route, 'label' => $label, 'position' => $position];
    }
}
