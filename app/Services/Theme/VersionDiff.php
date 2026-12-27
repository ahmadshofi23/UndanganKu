<?php

declare(strict_types=1);

namespace App\Services\Theme;

/**
 * Beda antara dua versi tema, dalam kalimat yang bisa dibaca admin.
 *
 * Dipakai sebelum memindahkan undangan lama ke versi baru: changelog
 * menceritakan niatnya, daftar ini menunjukkan akibatnya.
 */
class VersionDiff
{
    public function __construct(
        private readonly SectionCatalog $catalog,
        private readonly TokenSchema $tokens,
    ) {}

    /**
     * @param  array<string, mixed>  $lama
     * @param  array<string, mixed>  $baru
     * @return array{sections: array<int, array{change: string, key: string, label: string, detail: string}>, tokens: array<int, array{change: string, label: string, from: string, to: string}>}
     */
    public function between(array $lama, array $baru): array
    {
        return [
            'sections' => $this->sections($lama, $baru),
            'tokens' => $this->tokens($lama, $baru),
        ];
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, array<string, mixed>>
     */
    private function petaSection(array $config): array
    {
        $peta = [];
        $sections = is_array($config['sections'] ?? null) ? $config['sections'] : [];

        foreach ($sections as $section) {
            if (is_array($section) && isset($section['key']) && is_string($section['key'])) {
                $peta[$section['key']] = $section;
            }
        }

        return $peta;
    }

    /**
     * @param  array<string, mixed>  $lama
     * @param  array<string, mixed>  $baru
     * @return array<int, array{change: string, key: string, label: string, detail: string}>
     */
    private function sections(array $lama, array $baru): array
    {
        $sebelum = $this->petaSection($lama);
        $sesudah = $this->petaSection($baru);
        $beda = [];

        foreach ($sesudah as $key => $section) {
            $label = $this->catalog->label($key);

            if (! isset($sebelum[$key])) {
                $beda[] = $this->beda('added', $key, $label, 'Section baru.');

                continue;
            }

            $dulu = $sebelum[$key];

            if (($dulu['variant'] ?? null) !== ($section['variant'] ?? null)) {
                $beda[] = $this->beda('variant', $key, $label, sprintf(
                    'Varian %s → %s.',
                    $this->catalog->variantLabel($key, (string) ($dulu['variant'] ?? '')),
                    $this->catalog->variantLabel($key, (string) ($section['variant'] ?? '')),
                ));
            }

            $dulunyaNyala = ($dulu['enabled'] ?? true) !== false;
            $kiniNyala = ($section['enabled'] ?? true) !== false;

            if ($dulunyaNyala !== $kiniNyala) {
                $beda[] = $this->beda(
                    'enabled',
                    $key,
                    $label,
                    $kiniNyala ? 'Dinyalakan.' : 'Dimatikan.',
                );
            }

            if (($dulu['order'] ?? null) !== ($section['order'] ?? null)) {
                $beda[] = $this->beda('moved', $key, $label, sprintf(
                    'Urutan %s → %s.',
                    $dulu['order'] ?? '—',
                    $section['order'] ?? '—',
                ));
            }

            $opsiBeda = $this->opsi(
                is_array($dulu['options'] ?? null) ? $dulu['options'] : [],
                is_array($section['options'] ?? null) ? $section['options'] : [],
                $key,
            );

            if ($opsiBeda !== []) {
                $beda[] = $this->beda('options', $key, $label, implode(' ', $opsiBeda));
            }
        }

        foreach ($sebelum as $key => $section) {
            if (! isset($sesudah[$key])) {
                $beda[] = $this->beda('removed', $key, $this->catalog->label($key), 'Section dihapus.');
            }
        }

        return $beda;
    }

    /**
     * @param  array<string, mixed>  $dulu
     * @param  array<string, mixed>  $kini
     * @return array<int, string>
     */
    private function opsi(array $dulu, array $kini, string $key): array
    {
        $kalimat = [];

        foreach (array_unique([...array_keys($dulu), ...array_keys($kini)]) as $opsi) {
            $a = $dulu[$opsi] ?? null;
            $b = $kini[$opsi] ?? null;

            if ($a === $b) {
                continue;
            }

            $kalimat[] = sprintf(
                '%s: %s → %s.',
                $this->catalog->optionLabel($key, (string) $opsi),
                $this->ringkas($a),
                $this->ringkas($b),
            );
        }

        return $kalimat;
    }

    /**
     * @param  array<string, mixed>  $lama
     * @param  array<string, mixed>  $baru
     * @return array<int, array{change: string, label: string, from: string, to: string}>
     */
    private function tokens(array $lama, array $baru): array
    {
        $sebelum = is_array($lama['tokens'] ?? null) ? $lama['tokens'] : [];
        $sesudah = is_array($baru['tokens'] ?? null) ? $baru['tokens'] : [];
        $beda = [];

        foreach ($this->tokens->colorLabels() as $key => $label) {
            $a = $sebelum['color'][$key] ?? null;
            $b = $sesudah['color'][$key] ?? null;

            if ($a !== $b) {
                $beda[] = [
                    'change' => 'color',
                    'label' => $label,
                    'from' => $this->ringkas($a),
                    'to' => $this->ringkas($b),
                ];
            }
        }

        foreach (TokenSchema::FONT_ROLES as $role => $peran) {
            $a = $sebelum['font'][$role]['family'] ?? null;
            $b = $sesudah['font'][$role]['family'] ?? null;

            if ($a !== $b) {
                $beda[] = [
                    'change' => 'font',
                    'label' => $peran['label'],
                    'from' => $this->ringkas($a),
                    'to' => $this->ringkas($b),
                ];
            }
        }

        $gaya = [
            'radius' => 'Sudut membulat',
            'frame' => 'Bingkai',
            'ornament_set' => 'Ornamen',
            'animation' => 'Animasi',
        ];

        foreach ($gaya as $key => $label) {
            $a = $sebelum[$key] ?? null;
            $b = $sesudah[$key] ?? null;

            if ($a !== $b) {
                $beda[] = [
                    'change' => 'style',
                    'label' => $label,
                    'from' => $this->ringkas($this->tokens->styleLabel($key, $a)),
                    'to' => $this->ringkas($this->tokens->styleLabel($key, $b)),
                ];
            }
        }

        foreach (['display' => 'Skala judul', 'body' => 'Skala teks'] as $key => $label) {
            $a = $sebelum['scale'][$key] ?? null;
            $b = $sesudah['scale'][$key] ?? null;

            if ($a !== $b) {
                $beda[] = [
                    'change' => 'style',
                    'label' => $label,
                    'from' => $this->ringkas($a),
                    'to' => $this->ringkas($b),
                ];
            }
        }

        return $beda;
    }

    private function ringkas(mixed $nilai): string
    {
        return match (true) {
            $nilai === null => '—',
            is_bool($nilai) => $nilai ? 'menyala' : 'mati',
            is_array($nilai) => count($nilai).' item',
            default => (string) $nilai,
        };
    }

    /** @return array{change: string, key: string, label: string, detail: string} */
    private function beda(string $change, string $key, string $label, string $detail): array
    {
        return ['change' => $change, 'key' => $key, 'label' => $label, 'detail' => $detail];
    }
}
