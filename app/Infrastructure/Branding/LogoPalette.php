<?php

namespace App\Infrastructure\Branding;

use App\Domain\School\Branding\Theme;
use Illuminate\Support\Facades\Storage;

/**
 * Reads the main colours of a school logo (GD): the image is shrunk, its pixels are
 * grouped into colour buckets, and near-white / near-black / grey / transparent
 * pixels are ignored so that the brand colours come first.
 */
class LogoPalette
{
    /** @return list<string> hex colours, most present first */
    public function fromStorage(?string $path, int $count = 6): array
    {
        if (! $path || ! Storage::disk('public')->exists($path)) {
            return [];
        }

        return $this->fromBinary(Storage::disk('public')->get($path), $count);
    }

    /** @return list<string> */
    public function fromBinary(string $binary, int $count = 6): array
    {
        if (! function_exists('imagecreatefromstring')) {
            return [];
        }
        $image = @imagecreatefromstring($binary);
        if (! $image) {
            return [];
        }

        $size = 64;
        $small = imagecreatetruecolor($size, $size);
        imagealphablending($small, false);
        imagesavealpha($small, true);
        imagefill($small, 0, 0, imagecolorallocatealpha($small, 0, 0, 0, 127));
        // Nearest-neighbour sampling: no blended edge colours are introduced by the shrinking.
        imagecopyresized($small, $image, 0, 0, 0, 0, $size, $size, imagesx($image), imagesy($image));

        // Buckets of 5 bits per channel; each keeps a count and the sum of its pixels.
        $buckets = [];
        for ($x = 0; $x < $size; $x++) {
            for ($y = 0; $y < $size; $y++) {
                $c = imagecolorat($small, $x, $y);
                $alpha = ($c >> 24) & 0x7F;
                if ($alpha > 64) {
                    continue; // mostly transparent
                }
                $r = ($c >> 16) & 0xFF;
                $g = ($c >> 8) & 0xFF;
                $b = $c & 0xFF;
                [, $s, $l] = $this->hsl($r, $g, $b);
                if ($l > 0.92 || $l < 0.08 || $s < 0.18) {
                    continue; // background white, outline black, greys
                }
                $key = (($r >> 3) << 10) | (($g >> 3) << 5) | ($b >> 3);
                $buckets[$key] ??= [0, 0, 0, 0];
                $buckets[$key][0]++;
                $buckets[$key][1] += $r;
                $buckets[$key][2] += $g;
                $buckets[$key][3] += $b;
            }
        }
        imagedestroy($small);
        imagedestroy($image);

        uasort($buckets, fn ($a, $b) => $b[0] <=> $a[0]);

        // Edge pixels blended by anti-aliasing are rare: ignore colours under 1% of the logo.
        $minimum = max(3, (int) ceil(array_sum(array_column($buckets, 0)) * 0.01));

        // Keep distinct colours only (merge shades that are too close).
        $colors = [];
        foreach ($buckets as [$n, $r, $g, $b]) {
            if ($n < $minimum) {
                break;
            }
            $hex = Theme::hex(intdiv($r, $n), intdiv($g, $n), intdiv($b, $n));
            foreach ($colors as $kept) {
                if ($this->distance($hex, $kept) < 60) {
                    continue 2;
                }
            }
            $colors[] = $hex;
            if (count($colors) >= $count) {
                break;
            }
        }

        return $colors;
    }


    /** @return array{float,float,float} hue (0-360), saturation, lightness (0-1) */
    private function hsl(int $r, int $g, int $b): array
    {
        $r /= 255;
        $g /= 255;
        $b /= 255;
        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $l = ($max + $min) / 2;
        if ($max === $min) {
            return [0, 0, $l];
        }
        $d = $max - $min;
        $s = $l > 0.5 ? $d / (2 - $max - $min) : $d / ($max + $min);
        $h = match ($max) {
            $r => ($g - $b) / $d + ($g < $b ? 6 : 0),
            $g => ($b - $r) / $d + 2,
            default => ($r - $g) / $d + 4,
        };

        return [$h * 60, $s, $l];
    }

    private function distance(string $a, string $b): float
    {
        [$r1, $g1, $b1] = Theme::rgb($a);
        [$r2, $g2, $b2] = Theme::rgb($b);

        return sqrt(($r1 - $r2) ** 2 + ($g1 - $g2) ** 2 + ($b1 - $b2) ** 2);
    }
}
