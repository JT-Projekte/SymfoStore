<?php

declare(strict_types=1);

namespace App\Tests\Unit\Admin;

use App\Admin\Domain\AdminRole;
use App\Admin\Domain\AdminUser;
use PHPUnit\Framework\TestCase;

final class AdminUserTest extends TestCase
{
    public function testRolesAlwaysIncludeBackoffice(): void
    {
        $user = new AdminUser('Support@Example.com ', 'Sam', [AdminRole::Support]);

        self::assertSame('support@example.com', $user->getEmail());
        self::assertSame(['ROLE_SUPPORT', 'ROLE_BACKOFFICE'], $user->getRoles());

        $user->setRoleNames(['ROLE_WAREHOUSE', 'ROLE_INVALID']);
        self::assertSame([AdminRole::Warehouse], $user->getAdminRoles());
    }

    public function testTotpIsOnlyActiveAfterConfirmation(): void
    {
        $user = new AdminUser('a@example.com', 'A', [AdminRole::Admin]);
        self::assertFalse($user->isTotpAuthenticationEnabled());

        $user->beginTotpEnrolment('SECRET');
        self::assertFalse($user->isTotpAuthenticationEnabled());
        self::assertNotNull($user->getTotpAuthenticationConfiguration());

        $user->confirmTotp(new \DateTimeImmutable());
        self::assertTrue($user->isTotpAuthenticationEnabled());

        $user->resetTotp();
        self::assertFalse($user->isTotpAuthenticationEnabled());
        self::assertNull($user->getTotpAuthenticationConfiguration());
    }
}
