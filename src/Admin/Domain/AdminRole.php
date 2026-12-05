<?php

declare(strict_types=1);

namespace App\Admin\Domain;

/**
 * Least-privilege back-office roles. Every role implies ROLE_BACKOFFICE (admin area access),
 * see the role_hierarchy in config/packages/security.yaml.
 */
enum AdminRole: string
{
    /** Everything, including settings, admin users and the audit log. */
    case Admin = 'ROLE_ADMIN';
    /** Catalog, pricing, orders, customers, content, marketing. */
    case ShopManager = 'ROLE_SHOP_MANAGER';
    /** Orders and customers (read, notes, cancellations, refunds). */
    case Support = 'ROLE_SUPPORT';
    /** Fulfilment: shipments, tracking numbers, stock. */
    case Warehouse = 'ROLE_WAREHOUSE';

    public function label(): string
    {
        return 'admin.role.'.strtolower($this->name);
    }

    /**
     * @return array<string, string> label => role, for choice fields
     */
    public static function choices(): array
    {
        $choices = [];
        foreach (self::cases() as $case) {
            $choices[$case->label()] = $case->value;
        }

        return $choices;
    }
}
