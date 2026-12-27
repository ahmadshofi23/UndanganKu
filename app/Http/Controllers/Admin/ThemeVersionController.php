<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\VersionStatus;
use App\Http\Controllers\Controller;
use App\Jobs\GenerateOgImage;
use App\Models\Invitation;
use App\Models\Theme;
use App\Models\ThemeVersion;
use App\Services\Theme\PublishValidator;
use App\Services\Theme\VersionDiff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ThemeVersionController extends Controller
{
    public function __construct(
        private readonly VersionDiff $diff,
        private readonly PublishValidator $validator,
    ) {}

    /** Banding dua versi, dan daftar undangan yang masih tertinggal di versi lama. */
    public function show(Request $request, Theme $theme): Response
    {
        $versions = $theme->versions()->orderByDesc('version')->get();

        $terbit = $versions->firstWhere('status', VersionStatus::Published);
        $ke = $this->pilihVersi($versions, $request->integer('ke'), $terbit);

        // Pasangan bawaan: versi terbit dibandingkan dengan versi tepat
        // sebelumnya, karena itu yang ditinggalkan undangan lama.
        $sebelumnya = $ke === null
            ? null
            : $versions->where('version', '<', $ke->version)->first();

        $dari = $this->pilihVersi($versions, $request->integer('dari'), $sebelumnya);

        return Inertia::render('Admin/Themes/Versions', [
            'theme' => [
                'slug' => $theme->slug,
                'name' => $theme->name,
            ],
            'versions' => $versions->map(fn (ThemeVersion $v): array => [
                'version' => $v->version,
                'status' => $v->status->value,
                'statusLabel' => $v->status->label(),
                'changelog' => $v->changelog,
                'publishedAt' => $v->published_at?->toDateString(),
                'usage' => $v->invitations()->count(),
            ])->all(),
            'dari' => $dari?->version,
            'ke' => $ke?->version,
            'diff' => $dari !== null && $ke !== null
                ? $this->diff->between($dari->config, $ke->config)
                : null,
            'target' => $terbit?->version,
            'tertinggal' => $terbit === null ? [] : $this->tertinggal($theme, $terbit),
        ]);
    }

    /**
     * Pindahkan undangan ke versi terbit.
     *
     * Satu per satu atau borongan; keduanya lewat jalan yang sama, karena
     * borongan hanyalah banyak keputusan yang sama.
     */
    public function move(Request $request, Theme $theme): RedirectResponse
    {
        $validated = $request->validate([
            'slugs' => ['required', 'array', 'min:1', 'max:200'],
            'slugs.*' => ['required', 'string'],
        ]);

        /** @var ThemeVersion|null $terbit */
        $terbit = $theme->versions()->where('status', VersionStatus::Published)->first();

        if ($terbit === null) {
            throw ValidationException::withMessages([
                'slugs' => 'Tema ini belum punya versi terbit untuk dituju.',
            ]);
        }

        if (! $this->validator->passes($terbit->config)) {
            throw ValidationException::withMessages([
                'slugs' => 'Versi terbit tidak lolos pemeriksaan; perbaiki dulu sebelum memindahkan undangan.',
            ]);
        }

        $undangan = Invitation::query()
            ->whereIn('slug', $validated['slugs'])
            ->whereRelation('themeVersion', 'theme_id', $theme->id)
            ->where('theme_version_id', '!=', $terbit->id)
            ->get();

        foreach ($undangan as $satu) {
            $satu->forceFill(['theme_version_id' => $terbit->id])->save();

            /*
             * Versi baru boleh membawa warna utama yang lain, dan warna itu
             * ikut tergambar di kartu pratinjau WhatsApp. Tanpa ini undangan
             * berpindah versi tapi kartunya tetap berwarna lama.
             */
            GenerateOgImage::dispatch($satu->id);
        }

        $berapa = $undangan->count();

        return back()->with('success', $berapa === 0
            ? 'Tidak ada undangan yang perlu dipindahkan.'
            : "{$berapa} undangan dipindahkan ke versi {$terbit->version}.");
    }

    /**
     * @param  Collection<int, ThemeVersion>  $versions
     */
    private function pilihVersi(Collection $versions, int $diminta, ?ThemeVersion $bawaan): ?ThemeVersion
    {
        return $versions->firstWhere('version', $diminta) ?? $bawaan ?? $versions->first();
    }

    /**
     * Undangan yang masih menyemat versi selain versi terbit.
     *
     * @return array<int, array<string, mixed>>
     */
    private function tertinggal(Theme $theme, ThemeVersion $terbit): array
    {
        return Invitation::query()
            ->with('themeVersion')
            ->whereRelation('themeVersion', 'theme_id', $theme->id)
            ->where('theme_version_id', '!=', $terbit->id)
            ->orderBy('slug')
            ->get()
            ->map(fn (Invitation $i): array => [
                'slug' => $i->slug,
                'title' => $i->title,
                'status' => $i->status->value,
                'statusLabel' => $i->status->label(),
                'live' => $i->status->isPubliclyVisible(),
                'version' => $i->themeVersion->version,
                /*
                 * Override yang mengganti daftar section membekukan tata
                 * letak undangan itu: penggabungan mengganti array secara
                 * total (dokumen 07 §penggabungan), jadi pindah versi tidak
                 * akan mengubah susunannya sama sekali. Harus dikatakan,
                 * bukan ditemukan sendiri oleh admin nanti.
                 */
                'beku' => isset($i->theme_overrides['sections']),
            ])
            ->all();
    }
}
