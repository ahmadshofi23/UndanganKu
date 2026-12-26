<?php

declare(strict_types=1);

namespace App\Services\Invitation;

/**
 * Mengubah token tema jadi CSS custom property. Partial section hanya boleh
 * memakai variabel ini — tidak ada hex atau nama font yang ditulis langsung,
 * sehingga satu partial melayani semua tema (dokumen 07).
 */
class CssTokenBuilder
{
    private const FONT_FALLBACK = [
        'display' => 'Georgia, serif',
        'body' => 'system-ui, -apple-system, sans-serif',
        'script' => 'cursive',
    ];

    private const RADIUS = [
        'none' => '0px',
        'sm' => '6px',
        'md' => '10px',
        'lg' => '16px',
        'xl' => '24px',
    ];

    /** @param array<string, mixed> $tokens */
    public function build(array $tokens): string
    {
        $lines = [];

        foreach ((array) ($tokens['color'] ?? []) as $name => $value) {
            if (! is_string($value) || ! $this->isHex($value)) {
                continue;
            }

            $slug = str_replace('_', '-', (string) $name);
            $lines[] = "--uk-color-{$slug}:{$value}";
            $lines[] = "--uk-rgb-{$slug}:{$this->toRgb($value)}";
        }

        foreach (self::FONT_FALLBACK as $role => $fallback) {
            $family = data_get($tokens, "font.{$role}.family");

            if (! is_string($family) || $family === '') {
                continue;
            }

            $lines[] = "--uk-font-{$role}:\"{$family}\",{$fallback}";
        }

        $radius = (string) ($tokens['radius'] ?? 'lg');
        $lines[] = '--uk-radius:'.(self::RADIUS[$radius] ?? self::RADIUS['lg']);

        $scaleDisplay = (float) data_get($tokens, 'scale.display', 1.0);
        $scaleBody = (float) data_get($tokens, 'scale.body', 1.0);
        $lines[] = '--uk-scale-display:'.$this->number($scaleDisplay);
        $lines[] = '--uk-scale-body:'.$this->number($scaleBody);

        return implode(';', $lines).';';
    }

    /** Kelas tambahan pada <body> untuk bingkai, ornamen, dan animasi. */
    /** @param array<string, mixed> $tokens */
    public function bodyClasses(array $tokens): string
    {
        return collect([
            'uk-frame-'.($tokens['frame'] ?? 'none'),
            'uk-orn-'.($tokens['ornament_set'] ?? 'none'),
            'uk-anim-'.($tokens['animation'] ?? 'fade'),
        ])->map(fn (string $class) => str_replace('_', '-', $class))->implode(' ');
    }

    private function isHex(string $value): bool
    {
        return preg_match('/^#[0-9A-Fa-f]{6}$/', $value) === 1;
    }

    /** Dipakai untuk rgba() pada overlay cover. */
    private function toRgb(string $hex): string
    {
        [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x') ?? [0, 0, 0];

        return "{$r},{$g},{$b}";
    }

    private function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 3, '.', ''), '0'), '.') ?: '1';
    }
}
