<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\VersionStatus;
use App\Http\Controllers\Controller;
use App\Models\Theme;
use App\Models\ThemeVersion;
use App\Services\Theme\SectionCatalog;
use App\Services\Theme\TokenSchema;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ThemeBuilderController extends Controller
{
    public function __construct(
        private readonly SectionCatalog $catalog,
        private readonly TokenSchema $tokens,
    ) {}

    public function show(Theme $theme, int $version): Response
    {
        $themeVersion = $this->version($theme, $version);

        $theme->loadCount('invitations');

        return Inertia::render('Admin/Themes/Builder', [
            'theme' => [
                'slug' => $theme->slug,
                'name' => $theme->name,
                'status' => $theme->status->value,
                'statusLabel' => $theme->status->label(),
                'usage' => $theme->invitations_count,
            ],
            'version' => [
                'version' => $themeVersion->version,
                'status' => $themeVersion->status->value,
                'statusLabel' => $themeVersion->status->label(),
                'changelog' => $themeVersion->changelog,
                /*
                 * Versi terbit hanya bisa dibaca. Mengubahnya di tempat akan
                 * mengubah undangan yang sudah tayang tanpa pemiliknya tahu;
                 * perubahan selalu lewat draf baru.
                 */
                'editable' => $themeVersion->status === VersionStatus::Draft,
            ],
            'versions' => $theme->versions()
                ->orderByDesc('version')
                ->get()
                ->map(fn (ThemeVersion $v): array => [
                    'version' => $v->version,
                    'status' => $v->status->value,
                    'statusLabel' => $v->status->label(),
                ])
                ->all(),
            'sections' => $this->sectionsFor($themeVersion),
            'catalog' => $this->catalog->all(),
            'tokens' => $themeVersion->tokens(),
            'tokenSchema' => $this->tokens->all(),
        ]);
    }

    /**
     * Simpan susunan section ke draf.
     *
     * Builder mengirim urutan lengkap, bukan selisihnya: urutan di layar
     * adalah urutan yang disimpan, jadi `order` ditulis ulang dari posisi
     * array dan tidak perlu dikirim klien.
     */
    public function update(Request $request, Theme $theme, int $version): RedirectResponse
    {
        $themeVersion = $this->version($theme, $version);

        if ($themeVersion->status !== VersionStatus::Draft) {
            throw ValidationException::withMessages([
                'sections' => 'Versi yang sudah terbit tidak bisa diubah. Buat draf baru dulu.',
            ]);
        }

        $validated = $request->validate([
            'sections' => ['present', 'array', 'max:40'],
            'sections.*.key' => ['required', 'string', 'max:40'],
            'sections.*.variant' => ['required', 'string', 'max:60'],
            'sections.*.enabled' => ['required', 'boolean'],
            'sections.*.options' => ['sometimes', 'array'],
            'tokens' => ['sometimes', 'array'],
        ]);

        /** @var array<int, array{key: string, variant: string, enabled: bool, options?: array<string, mixed>}> $kiriman */
        $kiriman = $validated['sections'];

        $this->guardSections($kiriman);

        // Section yang opsinya tidak dikirim mempertahankan yang tersimpan,
        // supaya penyimpanan parsial tidak diam-diam mengembalikan semuanya
        // ke bawaan. Opsi melekat pada section, bukan pada varian — semua
        // varian satu section menerima daftar opsi yang sama — sehingga
        // berganti varian tidak membuat opsinya basi.
        $lama = collect($themeVersion->sections())->keyBy(fn (array $s): string => (string) ($s['key'] ?? ''));

        $sections = [];

        foreach ($kiriman as $i => $section) {
            $sections[] = [
                'key' => $section['key'],
                'variant' => $section['variant'],
                'order' => $i + 1,
                'enabled' => $section['enabled'],
                'options' => isset($section['options'])
                    ? $this->catalog->sanitizeOptions($section['key'], $section['options'])
                    : ($lama->get($section['key'])['options'] ?? []),
            ];
        }

        $config = $themeVersion->config;
        $config['sections'] = $sections;

        if (isset($validated['tokens'])) {
            $config['tokens'] = $this->tokens->sanitize(
                $validated['tokens'],
                is_array($config['tokens'] ?? null) ? $config['tokens'] : [],
            );
        }

        $themeVersion->forceFill(['config' => $config])->save();

        return back()->with('success', isset($validated['tokens'])
            ? 'Susunan section dan token disimpan ke draf.'
            : 'Susunan section disimpan ke draf.');
    }

    /**
     * Draf baru dari versi terakhir.
     *
     * Tema yang sudah terbit tidak punya draf untuk disunting, dan tanpa
     * jalan ini builder tidak bisa dibuka sama sekali untuk tema di katalog.
     */
    public function draft(Theme $theme): RedirectResponse
    {
        $draft = $theme->versions()->where('status', VersionStatus::Draft)->orderByDesc('version')->first();

        if ($draft !== null) {
            return redirect()->route('admin.themes.builder', [$theme->slug, $draft->version]);
        }

        $sumber = $theme->versions()->orderByDesc('version')->first();

        if ($sumber === null) {
            return back()->with('success', "{$theme->name} belum punya versi untuk disalin.");
        }

        $baru = DB::transaction(fn (): ThemeVersion => ThemeVersion::query()->create([
            'theme_id' => $theme->id,
            'version' => (int) $theme->versions()->max('version') + 1,
            'config' => $sumber->config,
            'changelog' => null,
            'status' => VersionStatus::Draft,
            'created_by' => request()->user()?->id,
        ]));

        return redirect()
            ->route('admin.themes.builder', [$theme->slug, $baru->version])
            ->with('success', "Draf versi {$baru->version} dibuat dari versi {$sumber->version}.");
    }

    /**
     * Section draf, urut, dengan varian tak dikenal dibuang.
     *
     * Varian bisa dinonaktifkan setelah tema memakainya. Menampilkannya di
     * builder berarti menawarkan pilihan yang akan dilewati saat render.
     *
     * @return array<int, array<string, mixed>>
     */
    private function sectionsFor(ThemeVersion $version): array
    {
        $sections = collect($version->sections())
            ->filter(fn (array $s): bool => isset($s['key'], $s['variant'])
                && $this->catalog->knows((string) $s['key'], (string) $s['variant']))
            ->sortBy(fn (array $s): float => (float) ($s['order'] ?? PHP_INT_MAX))
            ->values();

        return $sections
            ->map(fn (array $s): array => [
                'key' => (string) $s['key'],
                'label' => $this->catalog->label((string) $s['key']),
                'variant' => (string) $s['variant'],
                'enabled' => ($s['enabled'] ?? true) !== false,
                'options' => is_array($s['options'] ?? null) ? $s['options'] : [],
            ])
            ->all();
    }

    /**
     * @param  array<int, array{key: string, variant: string, enabled: bool, options?: array<string, mixed>}>  $sections
     *
     * @throws ValidationException
     */
    private function guardSections(array $sections): void
    {
        $seen = [];

        foreach ($sections as $i => $section) {
            if (! $this->catalog->knows($section['key'], $section['variant'])) {
                throw ValidationException::withMessages([
                    "sections.{$i}.variant" => "Varian {$section['key']}/{$section['variant']} tidak dikenal engine.",
                ]);
            }

            /*
             * Satu section hanya boleh sekali. Konfigurasi memang berupa
             * daftar, jadi dua sampul bisa saja tertulis — dan akan dirender
             * dua kali di halaman tamu.
             */
            if (isset($seen[$section['key']])) {
                throw ValidationException::withMessages([
                    "sections.{$i}.key" => "Section {$this->catalog->label($section['key'])} terpasang lebih dari sekali.",
                ]);
            }

            $seen[$section['key']] = true;
        }
    }

    private function version(Theme $theme, int $version): ThemeVersion
    {
        /** @var ThemeVersion */
        return $theme->versions()->where('version', $version)->firstOrFail();
    }
}
