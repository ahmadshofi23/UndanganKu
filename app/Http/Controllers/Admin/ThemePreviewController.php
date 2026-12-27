<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guest;
use App\Models\Invitation;
use App\Models\Theme;
use App\Models\ThemeVersion;
use App\Services\Guest\GuestResolution;
use App\Services\Invitation\RenderContextFactory;
use App\Services\Theme\SectionCatalog;
use App\Services\Theme\TokenSchema;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Pratinjau draf tema di atas data undangan contoh.
 *
 * Dikirim lewat POST, bukan GET, karena yang dirender adalah susunan yang
 * sedang dikerjakan admin dan belum tersimpan — menaruhnya di URL berarti
 * seluruh konfigurasi tema ikut ke log peramban dan server.
 */
class ThemePreviewController extends Controller
{
    public function __construct(
        private readonly SectionCatalog $catalog,
        private readonly TokenSchema $tokens,
        private readonly RenderContextFactory $contextFactory,
    ) {}

    public function __invoke(Request $request, Theme $theme, int $version): Response
    {
        /** @var ThemeVersion $themeVersion */
        $themeVersion = $theme->versions()->where('version', $version)->firstOrFail();

        $validated = $request->validate([
            'sections' => ['sometimes', 'array', 'max:40'],
            'sections.*.key' => ['required', 'string', 'max:40'],
            'sections.*.variant' => ['required', 'string', 'max:60'],
            'sections.*.enabled' => ['required', 'boolean'],
            'sections.*.options' => ['sometimes', 'array'],
            'tokens' => ['sometimes', 'array'],
        ]);

        $invitation = $this->sampleInvitation($theme);

        if ($invitation === null) {
            return response()->view('admin.preview-unavailable', [
                'theme' => $theme,
            ], 200);
        }

        $context = $this->contextFactory->make(
            invitation: $invitation,
            guest: $this->sampleGuest(),
            preview: true,
            config: $this->config($themeVersion, $validated),
        );

        return response()->view('invitation.show', ['ctx' => $context]);
    }

    /**
     * Tamu contoh untuk pratinjau: terdaftar, bukan nama mentah.
     *
     * Section seperti `qr_guest` dan `seating` hanya tampil untuk tamu
     * terdaftar. Pratinjau yang memakai nama mentah akan melewatkannya,
     * dan admin yang baru saja memasang kartu QR melihat halaman kosong
     * lalu menyimpulkan temanya rusak. Yang sedang dirancang di builder
     * adalah tampilannya, jadi pratinjau harus menunjukkannya.
     *
     * Model ini tidak disimpan: tidak ada tamu palsu yang menetap di
     * basis data undangan demo.
     */
    private function sampleGuest(): GuestResolution
    {
        $guest = new Guest([
            'name' => 'Bapak/Ibu Budi Santoso',
            'quota' => 2,
            'table_number' => '7',
        ]);

        // Token contoh, panjangnya sama dengan token sungguhan supaya QR
        // yang tampil di pratinjau sebesar QR yang akan dicetak.
        $guest->token = 'PratinjauA';

        return new GuestResolution($guest, $guest->name, isRegistered: true);
    }

    /**
     * Konfigurasi yang dirender: susunan di layar bila dikirim, selain itu
     * yang tersimpan di versi ini.
     *
     * Disaring lewat jalur yang sama dengan penyimpanan, supaya pratinjau
     * tidak pernah menunjukkan sesuatu yang tidak akan pernah bisa disimpan.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function config(ThemeVersion $themeVersion, array $validated): array
    {
        $config = $themeVersion->config;

        if (isset($validated['tokens'])) {
            $config['tokens'] = $this->tokens->sanitize(
                $validated['tokens'],
                is_array($config['tokens'] ?? null) ? $config['tokens'] : [],
            );
        }

        if (! isset($validated['sections'])) {
            return $config;
        }

        $sections = [];

        foreach ($validated['sections'] as $i => $section) {
            if (! $this->catalog->knows($section['key'], $section['variant'])) {
                continue;
            }

            $sections[] = [
                'key' => $section['key'],
                'variant' => $section['variant'],
                'order' => $i + 1,
                'enabled' => $section['enabled'],
                'options' => $this->catalog->sanitizeOptions($section['key'], $section['options'] ?? []),
            ];
        }

        $config['sections'] = $sections;

        return $config;
    }

    /**
     * Undangan contoh yang datanya dipinjam.
     *
     * Undangan demo tema ini lebih dulu; kalau belum ada — tema baru belum
     * punya — dipakai demo mana pun yang jenis acaranya didukung tema ini.
     * Data undangan tidak terikat tema (arsitektur tiga lapis), jadi
     * meminjamnya menghasilkan pratinjau yang sah, bukan tambalan.
     */
    private function sampleInvitation(Theme $theme): ?Invitation
    {
        $milikSendiri = Invitation::query()
            ->where('is_demo', true)
            ->whereRelation('themeVersion', 'theme_id', $theme->id)
            ->first();

        if ($milikSendiri !== null) {
            return $milikSendiri;
        }

        /** @var array<int, string> $jenis */
        $jenis = $theme->event_type_keys ?? [];

        return Invitation::query()
            ->where('is_demo', true)
            ->when($jenis !== [], fn ($q) => $q->whereHas(
                'eventType',
                fn ($e) => $e->whereIn('key', $jenis),
            ))
            ->first();
    }
}
