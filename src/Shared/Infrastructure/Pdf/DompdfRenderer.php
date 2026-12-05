<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Pdf;

use App\Shared\Application\Pdf\PdfRendererInterface;
use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Environment;

#[AsAlias(PdfRendererInterface::class)]
final readonly class DompdfRenderer implements PdfRendererInterface
{
    public function __construct(
        private Environment $twig,
        #[Autowire('%kernel.cache_dir%/dompdf')]
        private string $tempDir,
    ) {
    }

    public function render(string $template, array $context): string
    {
        if (!is_dir($this->tempDir)) {
            @mkdir($this->tempDir, 0o775, true);
        }
        $options = new Options();
        $options->setIsRemoteEnabled(false);       // never fetch remote resources
        $options->setIsPhpEnabled(false);
        $options->setDefaultFont('DejaVu Sans');    // covers €, umlauts, ß
        $options->setTempDir($this->tempDir);
        $options->setFontCache($this->tempDir);
        $options->setChroot([\dirname(__DIR__, 4).'/public']);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($this->twig->render($template, $context), 'UTF-8');
        $dompdf->setPaper('A4');
        $dompdf->render();

        return (string) $dompdf->output();
    }
}
