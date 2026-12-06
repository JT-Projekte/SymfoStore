<?php

declare(strict_types=1);

namespace App\Integration\Infrastructure\Security;

use App\Integration\Domain\ApiToken;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\AccessToken\AccessTokenHandlerInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;

final readonly class ApiTokenHandler implements AccessTokenHandlerInterface
{
    public function __construct(
        private EntityManagerInterface $em,
        private ClockInterface $clock,
    ) {
    }

    public function getUserBadgeFrom(#[\SensitiveParameter] string $accessToken): UserBadge
    {
        $token = $this->em->getRepository(ApiToken::class)->findOneBy(['tokenHash' => ApiToken::hash($accessToken)]);
        if (!$token instanceof ApiToken || !$token->isActive()) {
            throw new BadCredentialsException('Invalid API token.');
        }
        $now = $this->clock->now();
        if (!$token->getLastUsedAt() instanceof \DateTimeImmutable || $token->getLastUsedAt() < $now->modify('-5 minutes')) {
            $token->markUsed($now);
            $this->em->flush();
        }
        $client = new ApiClient($token->getId()->toRfc4122(), $token->getName(), $token->canWrite());

        return new UserBadge($client->getUserIdentifier(), static fn (): ApiClient => $client);
    }
}
