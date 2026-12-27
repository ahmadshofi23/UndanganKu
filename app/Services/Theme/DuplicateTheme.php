<?php

declare(strict_types=1);

namespace App\Services\Theme;

use App\Enums\ThemeStatus;
use App\Enums\VersionStatus;
use App\Models\Theme;
use App\Models\ThemeVersion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Menyalin sebuah tema beserta satu versi kerjanya.
 *
 * Dipakai sebagai cara utama membuat tema baru: menyalin tema yang sudah
 * jadi lalu mengubahnya jauh lebih jarang salah daripada menyusun konfigurasi
 * dari nol, dan hasilnya selalu lolos validator karena titik awalnya sudah
 * pernah terbit.
 */
class DuplicateTheme
{
    public function handle(Theme $source, string $name, ?User $actor = null): Theme
    {
        return DB::transaction(function () use ($source, $name, $actor): Theme {
            $copy = Theme::query()->create([
                'name' => $name,
                'slug' => $this->uniqueSlug($name),
                'category' => $source->category,
                'event_type_keys' => $source->event_type_keys,
                'thumbnail_path' => $source->thumbnail_path,
                'tier' => $source->tier,
                // Salinan selalu lahir sebagai draf: tema yang langsung
                // terbit akan muncul di katalog sebelum sempat diperiksa.
                'status' => ThemeStatus::Draft,
                // demo_slug menunjuk undangan demo milik tema asal; dibiarkan
                // kosong sampai salinan ini punya demonya sendiri.
                'demo_slug' => null,
                'sort_order' => $source->sort_order,
            ]);

            ThemeVersion::query()->create([
                'theme_id' => $copy->id,
                'version' => 1,
                'config' => $this->sourceConfig($source),
                'changelog' => "Disalin dari {$source->name}.",
                'status' => VersionStatus::Draft,
                'created_by' => $actor?->id,
            ]);

            return $copy->refresh();
        });
    }

    /**
     * Konfigurasi yang disalin: versi terbit bila ada, kalau tidak versi
     * terbaru apa pun statusnya.
     *
     * @return array<string, mixed>
     */
    private function sourceConfig(Theme $source): array
    {
        $version = $source->publishedVersion
            ?? $source->versions()->orderByDesc('version')->first();

        if ($version === null) {
            // Tema tanpa satu pun versi: salinannya mulai kosong, dan
            // validator publish yang akan menolaknya sampai diisi.
            return [];
        }

        return $version->config;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $n = 2;

        // Slug dipakai di URL katalog publik, jadi tabrakan harus diselesaikan
        // di sini, bukan dibiarkan jadi error unique constraint.
        while (Theme::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$n;
            $n++;
        }

        return $slug;
    }
}
