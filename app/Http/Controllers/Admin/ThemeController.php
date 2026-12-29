<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\ThemeStatus;
use App\Enums\ThemeTier;
use App\Enums\VersionStatus;
use App\Http\Controllers\Controller;
use App\Models\EventType;
use App\Models\Theme;
use App\Models\ThemeVersion;
use App\Services\Theme\DuplicateTheme;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ThemeController extends Controller
{
    /** Tema baru, kosong, berisi satu section cover. */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'category' => ['required', 'string', 'max:40'],
            'tier' => ['required', Rule::enum(ThemeTier::class)],
            'event_type_keys' => ['required', 'array', 'min:1'],
            'event_type_keys.*' => ['string', Rule::in(EventType::query()->pluck('key'))],
        ]);

        $theme = DB::transaction(function () use ($validated): Theme {
            $theme = Theme::query()->create([
                ...$validated,
                'slug' => $this->uniqueSlug($validated['name']),
                'status' => ThemeStatus::Draft,
                'sort_order' => (int) Theme::query()->max('sort_order') + 1,
            ]);

            ThemeVersion::query()->create([
                'theme_id' => $theme->id,
                'version' => 1,
                'config' => $this->starterConfig(),
                'changelog' => 'Versi awal.',
                'status' => VersionStatus::Draft,
                'created_by' => request()->user()?->id,
            ]);

            return $theme;
        });

        return redirect()
            ->route('admin.themes.index')
            ->with('success', "Tema {$theme->name} dibuat sebagai draf.");
    }

    public function duplicate(Request $request, Theme $theme, DuplicateTheme $duplicator): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
        ]);

        $copy = $duplicator->handle($theme, $validated['name'], $request->user());

        return redirect()
            ->route('admin.themes.index')
            ->with('success', "{$copy->name} dibuat dari {$theme->name}.");
    }

    /**
     * Pensiunkan atau aktifkan kembali.
     *
     * Tema pensiun hilang dari katalog tapi undangan yang sudah memakainya
     * tetap tayang: undangan menyematkan theme_version_id, jadi tidak ada
     * yang berubah di halaman tamu.
     */
    public function retire(Theme $theme): RedirectResponse
    {
        if ($theme->status === ThemeStatus::Retired) {
            return back()->with('success', "{$theme->name} sudah pensiun.");
        }

        $theme->forceFill(['status' => ThemeStatus::Retired])->save();

        $terpakai = $theme->invitations()->count();

        return back()->with('success', $terpakai > 0
            ? "{$theme->name} dipensiunkan. {$terpakai} undangan yang memakainya tetap tayang."
            : "{$theme->name} dipensiunkan.");
    }

    public function restore(Theme $theme): RedirectResponse
    {
        if ($theme->status !== ThemeStatus::Retired) {
            return back()->with('success', "{$theme->name} tidak sedang pensiun.");
        }

        /*
         * Dikembalikan sebagai draf, bukan langsung terbit: tema dipensiunkan
         * karena suatu alasan, dan mengembalikannya ke katalog tanpa diperiksa
         * dulu akan mengulang alasan itu.
         */
        $theme->forceFill(['status' => ThemeStatus::Draft])->save();

        return back()->with('success', "{$theme->name} dikembalikan sebagai draf.");
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $n = 2;

        while (Theme::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$n;
            $n++;
        }

        return $slug;
    }

    /**
     * Titik awal tema baru: hanya cover.
     *
     * Validator publish mewajibkan section cover (dokumen 07 §validasi), jadi
     * tema baru lahir sudah memenuhi syarat itu dan sisanya ditambahkan di
     * builder.
     *
     * @return array<string, mixed>
     */
    private function starterConfig(): array
    {
        return [
            'schema_version' => 1,
            'tokens' => [
                /*
                 * Setiap warna di sini lolos validator publish. Sebelumnya
                 * tidak: primary #8A9A5B memberi teks tombol 3,06:1, sebuah
                 * galat PEMBLOKIR, jadi tema yang baru dibuat tidak akan
                 * pernah bisa diterbitkan sampai adminnya menebak sendiri
                 * warna mana yang salah. Tidak ada yang pernah tahu karena
                 * ketiga tema bawaan diisi seeder, bukan tombol ini.
                 */
                'color' => [
                    'primary' => '#5F6C3C',
                    'secondary' => '#BCC9AC',
                    'accent' => '#7B6318',
                    'bg' => '#FAF7F2',
                    'surface' => '#FFFFFF',
                    'text' => '#2E2A26',
                    'muted' => '#6B645D',
                    'on_primary' => '#FFFFFF',
                    'overlay' => '#1A1613',
                    'on_cover' => '#FFFFFF',
                ],
                'font' => [
                    'display' => ['family' => 'Cormorant Garamond', 'weights' => [400, 600]],
                    'body' => ['family' => 'Inter', 'weights' => [400, 500]],
                    'script' => null,
                ],
                'scale' => ['display' => 1.0, 'body' => 1.0],
                'radius' => 'lg',
                'frame' => 'none',
                'ornament_set' => 'none',
                'animation' => 'fade',
            ],
            'sections' => [
                ['key' => 'cover', 'variant' => 'cover-arch', 'order' => 1, 'enabled' => true, 'options' => []],
            ],
            'assets' => [],
        ];
    }
}
