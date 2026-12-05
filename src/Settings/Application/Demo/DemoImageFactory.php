<?php

declare(strict_types=1);

namespace App\Settings\Application\Demo;

/**
 * Draws simple, recognisable product illustrations with GD – demo data needs no network.
 */
final class DemoImageFactory
{
    private const int SIZE = 1000;

    public function create(string $shape, string $hexColor, string $background = '#f3f4f6'): string
    {
        $image = imagecreatetruecolor(self::SIZE, self::SIZE);
        if (false === $image) {
            throw new \RuntimeException('GD is not available.');
        }
        imagealphablending($image, true);
        imageantialias($image, true);

        $bg = $this->color($image, $background);
        imagefilledrectangle($image, 0, 0, self::SIZE, self::SIZE, $bg);

        $main = $this->color($image, $hexColor);
        $shade = $this->color($image, $this->darken($hexColor, 0.18));
        $light = $this->color($image, '#ffffff');
        $ink = $this->color($image, '#1f2937');

        // Soft floor shadow
        imagefilledellipse($image, 500, 880, 620, 70, $this->color($image, '#e5e7eb'));

        match ($shape) {
            'tshirt' => $this->tshirt($image, $main, $shade, false),
            'longsleeve' => $this->tshirt($image, $main, $shade, true),
            'hoodie' => $this->hoodie($image, $main, $shade),
            'trousers' => $this->trousers($image, $main, $shade),
            'bag' => $this->bag($image, $main, $shade),
            'beanie' => $this->beanie($image, $main, $shade, $light),
            'socks' => $this->socks($image, $main, $shade, $light),
            'mug' => $this->mug($image, $main, $shade),
            'candle' => $this->candle($image, $main, $shade),
            'coffee' => $this->pouch($image, $main, $shade, $light),
            'tea' => $this->box($image, $main, $shade, $light),
            'bottle' => $this->bottle($image, $main, $shade, $light),
            'book' => $this->book($image, $main, $shade, $light),
            'screen' => $this->screen($image, $main, $ink),
            'software' => $this->box($image, $main, $shade, $light),
            default => imagefilledellipse($image, 500, 480, 500, 500, $main),
        };

        ob_start();
        imagepng($image, null, 9);
        $png = (string) ob_get_clean();
        imagedestroy($image);

        return $png;
    }

    private function tshirt(\GdImage $im, int $main, int $shade, bool $long): void
    {
        $sleeveEnd = $long ? [[150, 640], [230, 680]] : [[140, 400], [250, 470]];
        $points = [
            380, 160, 440, 190, 500, 200, 560, 190, 620, 160,
            820, 250, $long ? 860 : 880, $long ? 650 : 420, $long ? 770 : 760, $long ? 690 : 480,
            700, 400, 700, 840, 300, 840, 300, 400,
            $sleeveEnd[1][0], $sleeveEnd[1][1], $sleeveEnd[0][0], $sleeveEnd[0][1], 180, 250,
        ];
        if ($long) {
            $points = [380, 160, 440, 190, 500, 200, 560, 190, 620, 160, 820, 250, 870, 660, 780, 680, 700, 400, 700, 840, 300, 840, 300, 400, 220, 680, 130, 660, 180, 250];
        }
        imagefilledpolygon($im, $points, $main);
        imagefilledarc($im, 500, 165, 140, 90, 0, 180, $shade, \IMG_ARC_PIE);
    }

    private function hoodie(\GdImage $im, int $main, int $shade): void
    {
        $this->tshirt($im, $main, $shade, true);
        imagefilledellipse($im, 500, 190, 260, 200, $shade);
        imagefilledellipse($im, 500, 215, 170, 140, $main);
        imagefilledrectangle($im, 400, 600, 600, 700, $shade);
        imagesetthickness($im, 8);
        imageline($im, 470, 260, 460, 420, $shade);
        imageline($im, 530, 260, 540, 420, $shade);
    }

    private function trousers(\GdImage $im, int $main, int $shade): void
    {
        imagefilledpolygon($im, [330, 150, 670, 150, 700, 860, 540, 860, 500, 380, 460, 860, 300, 860], $main);
        imagefilledrectangle($im, 330, 150, 670, 200, $shade);
    }

    private function bag(\GdImage $im, int $main, int $shade): void
    {
        imagesetthickness($im, 26);
        imagearc($im, 500, 330, 300, 360, 180, 360, $shade);
        imagefilledrectangle($im, 260, 330, 740, 840, $main);
        imagefilledrectangle($im, 260, 330, 740, 380, $shade);
    }

    private function beanie(\GdImage $im, int $main, int $shade, int $light): void
    {
        imagefilledarc($im, 500, 600, 520, 640, 180, 360, $main, \IMG_ARC_PIE);
        imagefilledrectangle($im, 240, 600, 760, 760, $shade);
        imagefilledellipse($im, 500, 270, 120, 120, $light);
    }

    private function socks(\GdImage $im, int $main, int $shade, int $light): void
    {
        foreach ([[300, 0], [520, 60]] as [$x, $dy]) {
            imagefilledrectangle($im, $x, 160 + $dy, $x + 170, 640 + $dy, $main);
            imagefilledellipse($im, $x + 150, 680 + $dy, 300, 160, $main);
            imagefilledrectangle($im, $x, 160 + $dy, $x + 170, 230 + $dy, $shade);
            imagefilledellipse($im, $x + 250, 690 + $dy, 90, 110, $light);
        }
    }

    private function mug(\GdImage $im, int $main, int $shade): void
    {
        imagesetthickness($im, 40);
        imagearc($im, 720, 520, 220, 260, 270, 90, $shade);
        imagefilledrectangle($im, 260, 300, 680, 820, $main);
        imagefilledellipse($im, 470, 300, 420, 70, $shade);
    }

    private function candle(\GdImage $im, int $main, int $shade): void
    {
        imagefilledrectangle($im, 360, 380, 640, 840, $main);
        imagefilledellipse($im, 500, 380, 280, 60, $shade);
        imagefilledellipse($im, 500, 290, 70, 140, $this->color($im, '#f59e0b'));
        imagefilledellipse($im, 500, 310, 34, 80, $this->color($im, '#fde68a'));
    }

    private function pouch(\GdImage $im, int $main, int $shade, int $light): void
    {
        imagefilledpolygon($im, [320, 200, 680, 200, 720, 840, 280, 840], $main);
        imagefilledrectangle($im, 320, 200, 680, 260, $shade);
        imagefilledrectangle($im, 380, 440, 620, 640, $light);
        imagefilledellipse($im, 500, 540, 110, 150, $shade);
    }

    private function box(\GdImage $im, int $main, int $shade, int $light): void
    {
        imagefilledpolygon($im, [250, 330, 600, 250, 750, 330, 400, 410], $shade);
        imagefilledpolygon($im, [250, 330, 400, 410, 400, 830, 250, 750], $main);
        imagefilledpolygon($im, [400, 410, 750, 330, 750, 750, 400, 830], $main);
        imagefilledrectangle($im, 470, 520, 680, 640, $light);
    }

    private function bottle(\GdImage $im, int $main, int $shade, int $light): void
    {
        imagefilledrectangle($im, 455, 130, 545, 260, $shade);
        imagefilledpolygon($im, [455, 260, 545, 260, 640, 400, 640, 840, 360, 840, 360, 400], $main);
        imagefilledrectangle($im, 390, 520, 610, 700, $light);
    }

    private function book(\GdImage $im, int $main, int $shade, int $light): void
    {
        imagefilledrectangle($im, 300, 160, 720, 840, $main);
        imagefilledrectangle($im, 300, 160, 350, 840, $shade);
        imagefilledrectangle($im, 400, 300, 660, 330, $light);
        imagefilledrectangle($im, 400, 360, 600, 380, $light);
    }

    private function screen(\GdImage $im, int $main, int $ink): void
    {
        imagefilledrectangle($im, 160, 220, 840, 680, $ink);
        imagefilledrectangle($im, 190, 250, 810, 650, $main);
        imagefilledellipse($im, 360, 420, 160, 160, $this->color($im, '#fde68a'));
        imagefilledpolygon($im, [190, 650, 420, 430, 560, 560, 680, 470, 810, 600, 810, 650], $this->color($im, '#1f2937'));
        imagefilledrectangle($im, 450, 680, 550, 790, $ink);
        imagefilledrectangle($im, 360, 790, 640, 820, $ink);
    }

    private function color(\GdImage $image, string $hex): int
    {
        $hex = ltrim($hex, '#');
        $channel = static fn (int $offset): int => max(0, min(255, (int) hexdec(substr($hex, $offset, 2))));
        $color = imagecolorallocate($image, $channel(0), $channel(2), $channel(4));

        return false === $color ? 0 : $color;
    }

    private function darken(string $hex, float $amount): string
    {
        $hex = ltrim($hex, '#');
        $parts = [];
        foreach ([0, 2, 4] as $offset) {
            $parts[] = str_pad(dechex((int) max(0, hexdec(substr($hex, $offset, 2)) * (1 - $amount))), 2, '0', \STR_PAD_LEFT);
        }

        return '#'.implode('', $parts);
    }
}
