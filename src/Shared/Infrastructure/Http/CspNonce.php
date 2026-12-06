<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http;

use Symfony\Contracts\Service\ResetInterface;
use Twig\Attribute\AsTwigFunction;

/**
 * Per-request nonce for the Content-Security-Policy. Templates add it to their
 * script tags: `<script nonce="{{ csp_nonce() }}">` (importmap does it already).
 */
final class CspNonce implements ResetInterface
{
    private ?string $nonce = null;

    #[AsTwigFunction('csp_nonce')]
    public function get(): string
    {
        return $this->nonce ??= rtrim(strtr(base64_encode(random_bytes(18)), '+/', '-_'), '=');
    }

    public function isUsed(): bool
    {
        return null !== $this->nonce;
    }

    public function reset(): void
    {
        $this->nonce = null;
    }
}
