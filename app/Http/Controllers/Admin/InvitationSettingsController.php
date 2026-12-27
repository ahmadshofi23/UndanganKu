<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\GenerateOgImage;
use App\Models\Invitation;
use App\Models\ThemeVersion;
use App\Services\Order\SlugAvailability;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InvitationSettingsController extends Controller
{
    public function update(Request $request, Invitation $invitation, SlugAvailability $slugs): RedirectResponse
    {
        $this->authorize('update', $invitation);

        $validated = $request->validate([
            'slug' => ['required', 'string', 'min:3', 'max:60'],
            'locale' => ['required', 'string', 'in:id,en'],
            'settings' => ['array'],
            'settings.rsvp_enabled' => ['boolean'],
            'settings.moderate_wishes' => ['boolean'],
            'settings.show_name_disclaimer' => ['boolean'],
            'settings.music_autoplay' => ['boolean'],
        ]);

        $slug = mb_strtolower(trim($validated['slug']));

        /*
         * Mengubah slug undangan yang sudah terbit mematikan setiap tautan
         * yang sudah tersebar ke tamu. Ditolak, bukan diperingatkan.
         */
        if ($slug !== $invitation->slug && $invitation->published_at !== null) {
            return back()->withErrors([
                'slug' => 'Alamat tidak bisa diubah setelah undangan terbit — tautan yang sudah dibagikan ke tamu akan mati.',
            ]);
        }

        if ($slug !== $invitation->slug) {
            $verdict = $slugs->check($slug, $invitation->order_id);

            if (! $verdict->available) {
                return back()->withErrors(['slug' => (string) $verdict->message()]);
            }
        }

        $invitation->forceFill([
            'slug' => $slug,
            'settings' => [
                ...($invitation->settings ?? []),
                ...($validated['settings'] ?? []),
                'locale' => $validated['locale'],
            ],
        ])->save();

        return back()->with('success', 'Perubahan tersimpan');
    }

    public function appearance(Request $request, Invitation $invitation): RedirectResponse
    {
        $this->authorize('update', $invitation);

        $validated = $request->validate([
            'theme_version_id' => ['required', 'integer', Rule::exists(ThemeVersion::class, 'id')],
            'theme_overrides' => ['array'],
            'theme_overrides.tokens' => ['array'],
            'theme_overrides.sections' => ['array'],
        ]);

        $invitation->forceFill([
            'theme_version_id' => $validated['theme_version_id'],
            'theme_overrides' => $validated['theme_overrides'] ?? [],
        ])->save();

        /*
         * Gambar OG digambar memakai warna utama tema, jadi berganti tema
         * atau menimpa tokennya membuat kartu pratinjau yang sudah tersebar
         * berbeda warna dari undangannya.
         */
        GenerateOgImage::dispatch($invitation->id);

        return back()->with('success', 'Tampilan tersimpan');
    }
}
