<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\ThemeStatus;
use App\Enums\VersionStatus;
use App\Http\Controllers\Controller;
use App\Models\Theme;
use App\Models\ThemeVersion;
use App\Services\Theme\PublishValidator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ThemePublishController extends Controller
{
    public function __construct(private readonly PublishValidator $validator) {}

    /**
     * Temuan validator untuk susunan yang sedang dikerjakan.
     *
     * Dipanggil dengan debounce yang sama dengan pratinjau, supaya kontras
     * yang gagal terlihat saat warnanya disetel — bukan saat tombol publish
     * ditekan dan pekerjaannya sudah selesai.
     */
    public function check(Request $request, Theme $theme, int $version): JsonResponse
    {
        $config = $this->configDariPermintaan($request, $theme, $version);

        return response()->json([
            'findings' => $this->validator->check($config),
        ]);
    }

    public function store(Request $request, Theme $theme, int $version): RedirectResponse
    {
        /** @var ThemeVersion $themeVersion */
        $themeVersion = $theme->versions()->where('version', $version)->firstOrFail();

        if ($themeVersion->status !== VersionStatus::Draft) {
            throw ValidationException::withMessages([
                'changelog' => 'Hanya draf yang bisa diterbitkan.',
            ]);
        }

        $validated = $request->validate([
            'changelog' => ['required', 'string', 'min:4', 'max:500'],
        ]);

        /*
         * Yang divalidasi adalah yang tersimpan, bukan yang dikirim bersama
         * permintaan ini. Menerbitkan sesuatu yang berbeda dari isi draf
         * berarti versi terbit tidak sama dengan yang terakhir dilihat admin.
         */
        $temuan = $this->validator->blocking($themeVersion->config);

        if ($temuan !== []) {
            throw ValidationException::withMessages([
                'changelog' => 'Draf belum lolos pemeriksaan: '.$temuan[0]['message']
                    .(count($temuan) > 1 ? ' (dan '.(count($temuan) - 1).' masalah lain)' : ''),
            ]);
        }

        DB::transaction(function () use ($theme, $themeVersion, $validated): void {
            // Versi terbit sebelumnya diarsipkan, bukan dihapus: undangan
            // lama menyematkannya dan tetap harus bisa dirender.
            $theme->versions()
                ->where('status', VersionStatus::Published)
                ->whereKeyNot($themeVersion->getKey())
                ->update(['status' => VersionStatus::Archived]);

            $themeVersion->forceFill([
                'status' => VersionStatus::Published,
                'published_at' => now(),
                'changelog' => $validated['changelog'],
            ])->save();

            /*
             * Tema draf naik ke katalog saat versi pertamanya terbit — tanpa
             * ini tema baru tidak akan pernah bisa dipilih pelanggan, karena
             * tidak ada jalan lain yang mengubah statusnya. Tema pensiun
             * tetap pensiun: itu keputusan yang sengaja diambil.
             */
            if ($theme->status === ThemeStatus::Draft) {
                $theme->forceFill(['status' => ThemeStatus::Published])->save();
            }
        });

        return redirect()
            ->route('admin.themes.builder', [$theme->slug, $version])
            ->with('success', "Versi {$version} diterbitkan.");
    }

    /**
     * @return array<string, mixed>
     */
    private function configDariPermintaan(Request $request, Theme $theme, int $version): array
    {
        /** @var ThemeVersion $themeVersion */
        $themeVersion = $theme->versions()->where('version', $version)->firstOrFail();

        $config = $themeVersion->config;

        $validated = $request->validate([
            'sections' => ['sometimes', 'array', 'max:40'],
            'sections.*.key' => ['required', 'string', 'max:40'],
            'sections.*.variant' => ['required', 'string', 'max:60'],
            'sections.*.enabled' => ['required', 'boolean'],
            'tokens' => ['sometimes', 'array'],
        ]);

        /*
         * Sengaja TIDAK lewat TokenSchema::sanitize: pemeriksaan ini harus
         * melaporkan apa yang admin benar-benar ketik. Sanitizer akan
         * mengembalikan hex yang salah ke nilai tersimpan, sehingga
         * aturan 5 tidak akan pernah berbunyi.
         */
        if (isset($validated['tokens'])) {
            $config['tokens'] = array_replace(
                is_array($config['tokens'] ?? null) ? $config['tokens'] : [],
                $validated['tokens'],
            );
        }

        if (isset($validated['sections'])) {
            $sections = [];

            foreach ($validated['sections'] as $i => $section) {
                $sections[] = [
                    'key' => $section['key'],
                    'variant' => $section['variant'],
                    'order' => $i + 1,
                    'enabled' => $section['enabled'],
                ];
            }

            $config['sections'] = $sections;
        }

        return $config;
    }
}
