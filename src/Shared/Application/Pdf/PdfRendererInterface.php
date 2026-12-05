<?php

declare(strict_types=1);

namespace App\Shared\Application\Pdf;

/**
 * Renders a Twig template to PDF bytes. Default: dompdf (no extra service);
 * a Gotenberg adapter can replace it via the service alias.
 */
interface PdfRendererInterface
{
    /**
     * @param array<string, mixed> $context
     */
    public function render(string $template, array $context): string;
}
