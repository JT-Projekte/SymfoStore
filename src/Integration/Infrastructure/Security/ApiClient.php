<?php

declare(strict_types=1);

namespace App\Integration\Infrastructure\Security;

use Symfony\Component\Security\Core\User\UserInterface;

/**
 * The authenticated API token (stateless).
 */
final readonly class ApiClient implements UserInterface
{
    public function __construct(
        private string $tokenId,
        private string $name,
        private bool $canWrite,
    ) {
    }

    public function getRoles(): array
    {
        return $this->canWrite ? ['ROLE_API_READ', 'ROLE_API_WRITE'] : ['ROLE_API_READ'];
    }

    public function getUserIdentifier(): string
    {
        return 'api:'.$this->tokenId;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function eraseCredentials(): void
    {
    }
}
