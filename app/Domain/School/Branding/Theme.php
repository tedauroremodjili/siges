<?php

namespace App\Domain\School\Branding;

use App\Domain\School\Models\School;

/**
 * A school's workspace colours (schools.settings.appearance), turned into the CSS
 * variables used by public/css/app.css. Every derived colour is computed so that
 * text stays readable whatever colours the school picks.
 */
final class Theme
{
    // SIGES default palette = the colours of the SIGES logo (public/css/app.css).
    public const DEFAULTS = [
        'primary' => '#0169bb',   // buttons, links            → --blue
        'sidebar' => '#01285c',   // menu background           → --navy
        'accent' => '#03c6da',    // hover, active item, chips → --teal
        'highlight' => '#fdb90b', // markers, ring, brand line → --gold
    ];

    public function __construct(
        public readonly string $primary = self::DEFAULTS['primary'],
        public readonly string $sidebar = self::DEFAULTS['sidebar'],
        public readonly string $accent = self::DEFAULTS['accent'],
        public readonly string $highlight = self::DEFAULTS['highlight'],
        public readonly bool $showLogo = true,
    ) {}

    public static function for(?School $school): self
    {
        $a = ($school?->settings ?? [])['appearance'] ?? [];

        return self::fromArray($a);
    }

    public static function fromArray(array $a): self
    {
        $c = fn ($key) => self::validHex($a[$key] ?? null) ?? self::DEFAULTS[$key];

        return new self($c('primary'), $c('sidebar'), $c('accent'), $c('highlight'), (bool) ($a['show_logo'] ?? true));
    }

    /**
     * A full theme from the colours of a logo (most present first): a dark logo
     * colour becomes the menu, the most present remaining one the main colour,
     * and the most vivid others the accents. Missing roles are derived from the main colour.
     *
     * @param  list<string>  $palette
     */
    public static function fromPalette(array $palette, bool $showLogo = true): self
    {
        $palette = array_values(array_filter(array_map([self::class, 'validHex'], $palette)));
        if (! $palette) {
            return new self(showLogo: $showLogo);
        }

        // Menu: the darkest logo colour if it is dark enough.
        $darkest = collect($palette)->sortBy(fn ($c) => self::luminance($c))->first();
        $sidebar = self::luminance($darkest) < 0.06 && count($palette) > 1 ? $darkest : null;
        $rest = array_values(array_filter($palette, fn ($c) => $c !== $sidebar));

        // Main colour: the most present of the rest; accent: the most vivid of what is left.
        $main = array_shift($rest);
        $rest = collect($rest)->sortByDesc(fn ($c) => self::saturation($c))->values()->all();

        $accent = $rest[0] ?? self::shiftLightness($main, 0.3);
        $highlight = $rest[1] ?? $accent;

        return new self(
            self::darkenForContrast($main, '#ffffff', 4.5),
            $sidebar ?? self::mix($main, '#000000', 0.72),
            $accent,
            $highlight,
            $showLogo,
        );
    }

    private static function saturation(string $hex): float
    {
        $c = array_map(fn ($v) => $v / 255, self::rgb($hex));
        $max = max($c);
        $min = min($c);
        $l = ($max + $min) / 2;

        return $max === $min ? 0.0 : ($max - $min) / (1 - abs(2 * $l - 1));
    }

    public function isDefault(): bool
    {
        return array_values(self::DEFAULTS) === [$this->primary, $this->sidebar, $this->accent, $this->highlight];
    }

    public function toArray(): array
    {
        return ['primary' => $this->primary, 'sidebar' => $this->sidebar, 'accent' => $this->accent, 'highlight' => $this->highlight, 'show_logo' => $this->showLogo];
    }

    /** @return array<string,string> CSS custom properties (names used by public/css/app.css) */
    public function variables(): array
    {
        $sideDark = self::luminance($this->sidebar) < 0.35;
        $triplet = fn (string $hex) => implode(',', self::rgb($hex));

        return [
            // main colour
            '--blue' => $this->primary,
            '--blue-d' => self::mix($this->primary, '#000000', 0.18),
            '--blue-rgb' => $triplet($this->primary),
            '--primary' => self::darkenForContrast($this->primary, '#ffffff', 4.5), // links stay readable on white
            '--primary-d' => self::mix($this->primary, '#000000', 0.18),
            // menu (background is a gradient --navy → --navy-3)
            '--navy' => $this->sidebar,
            '--navy-2' => self::mix($this->sidebar, '#ffffff', 0.1),
            '--navy-3' => $sideDark ? self::mix($this->sidebar, '#000000', 0.25) : self::mix($this->sidebar, '#000000', 0.06),
            '--navy-rgb' => $triplet($this->sidebar),
            '--side' => $this->sidebar,
            '--side-t' => $sideDark ? self::mix($this->sidebar, '#ffffff', 0.75) : self::mix($this->sidebar, '#000000', 0.72),
            '--side-m' => $sideDark ? self::mix($this->sidebar, '#ffffff', 0.5) : self::mix($this->sidebar, '#000000', 0.5),
            '--side-h' => $sideDark ? '#ffffff' : '#111827',
            '--side-hover' => $sideDark ? 'rgba(255,255,255,.06)' : 'rgba(0,0,0,.05)',
            '--side-line' => $sideDark ? 'rgba(255,255,255,.06)' : 'rgba(0,0,0,.08)',
            // accents
            '--teal' => $this->accent,
            '--teal-d' => self::mix($this->accent, '#000000', 0.15),
            '--teal-l' => self::mix($this->accent, '#ffffff', 0.88),
            '--teal-rgb' => $triplet($this->accent),
            '--gold' => $this->highlight,
            '--gold-d' => self::mix($this->highlight, '#000000', 0.18),
            '--gold-h' => self::mix($this->highlight, '#ffffff', 0.18),
            '--gold-l' => self::mix($this->highlight, '#ffffff', 0.88),
            '--gold-rgb' => $triplet($this->highlight),
        ];
    }

    /** Empty for the default theme: public/css/app.css already holds the SIGES palette. */
    public function css(): string
    {
        if ($this->isDefault()) {
            return '';
        }
        $vars = collect($this->variables())->map(fn ($v, $k) => "$k:$v")->join(';');

        return ":root{{$vars}}";
    }

    private static function shiftLightness(string $hex, float $amount): string
    {
        return self::luminance($hex) > 0.4 ? self::mix($hex, '#000000', $amount) : self::mix($hex, '#ffffff', $amount);
    }

    // ---------------------------------------------------------------- colour maths

    public static function validHex(?string $value): ?string
    {
        return is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? strtolower($value) : null;
    }

    /** @return array{int,int,int} */
    public static function rgb(string $hex): array
    {
        return [hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2))];
    }

    public static function hex(int $r, int $g, int $b): string
    {
        return sprintf('#%02x%02x%02x', max(0, min(255, $r)), max(0, min(255, $g)), max(0, min(255, $b)));
    }

    /** $weight of $with mixed into $color (0 = $color, 1 = $with). */
    public static function mix(string $color, string $with, float $weight): string
    {
        [$r1, $g1, $b1] = self::rgb($color);
        [$r2, $g2, $b2] = self::rgb($with);

        return self::hex(
            (int) round($r1 + ($r2 - $r1) * $weight),
            (int) round($g1 + ($g2 - $g1) * $weight),
            (int) round($b1 + ($b2 - $b1) * $weight),
        );
    }

    /** WCAG relative luminance (0 black … 1 white). */
    public static function luminance(string $hex): float
    {
        $c = array_map(function ($v) {
            $v /= 255;

            return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, self::rgb($hex));

        return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
    }

    public static function contrast(string $a, string $b): float
    {
        $l = [self::luminance($a), self::luminance($b)];

        return (max($l) + 0.05) / (min($l) + 0.05);
    }

    /** White or near-black, whichever reads better on $background. */
    public static function readableOn(string $background): string
    {
        return self::contrast($background, '#ffffff') >= self::contrast($background, '#111827') ? '#ffffff' : '#111827';
    }

    /** Darkens $color step by step until it reaches $ratio against $background. */
    public static function darkenForContrast(string $color, string $background, float $ratio): string
    {
        $current = $color;
        for ($i = 0; $i < 20 && self::contrast($current, $background) < $ratio; $i++) {
            $current = self::mix($current, '#000000', 0.08);
        }

        return $current;
    }
}
