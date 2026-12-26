<?php

declare(strict_types=1);

use App\Jobs\GenerateStaticMap;
use App\Models\Invitation;
use App\Models\InvitationEvent;
use App\Services\Map\StaticMapFetcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');
    config(['undanganku.maps.key' => 'kunci-uji']);

    $this->event = InvitationEvent::factory()
        ->for(Invitation::factory())
        ->create(['lat' => -6.9175, 'lng' => 107.6191, 'static_map_path' => null]);
});

/** PNG sungguhan, seperti yang dikembalikan Google Static Maps. */
function pngPeta(int $width = 1280, int $height = 640): string
{
    $image = imagecreatetruecolor($width, $height);
    imagefilledrectangle($image, 0, 0, $width, $height, imagecolorallocate($image, 229, 227, 223));

    ob_start();
    imagepng($image);
    $bytes = (string) ob_get_clean();
    imagedestroy($image);

    return $bytes;
}

it('tidak mengambil peta bila kunci API belum diisi', function () {
    config(['undanganku.maps.key' => null]);
    Http::fake();

    expect(app(StaticMapFetcher::class)->fetch($this->event))->toBeNull();

    Http::assertNothingSent();
});

it('tidak mengambil peta bila acara tidak punya koordinat', function () {
    $this->event->forceFill(['lat' => null, 'lng' => null])->save();
    Http::fake();

    expect(app(StaticMapFetcher::class)->fetch($this->event))->toBeNull();

    Http::assertNothingSent();
});

it('mengubah PNG dari Google menjadi WebP', function () {
    // Peta jalan penuh bidang warna datar; WebP memangkasnya jauh lebih dalam.
    Http::fake(['maps.googleapis.com/*' => Http::response(pngPeta(), 200)]);

    $bytes = app(StaticMapFetcher::class)->fetch($this->event);

    expect($bytes)->not->toBeNull()
        ->and(substr((string) $bytes, 0, 4))->toBe('RIFF')
        ->and(substr((string) $bytes, 8, 4))->toBe('WEBP');
});

it('meminta koordinat, penanda, dan ukuran yang benar', function () {
    Http::fake(['maps.googleapis.com/*' => Http::response(pngPeta(), 200)]);

    app(StaticMapFetcher::class)->fetch($this->event);

    Http::assertSent(function (Request $request) {
        $query = [];
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        // numeric(10,7) kembali sebagai '-6.9175000', jadi dibandingkan
        // sebagai angka, bukan string.
        [$lat, $lng] = array_map(floatval(...), explode(',', $query['center']));

        return $lat === -6.9175
            && $lng === 107.6191
            && $query['markers'] === "color:0x8A9A5B|{$query['center']}"
            && $query['size'] === '640x320'
            && $query['scale'] === '2'
            && $query['zoom'] === '16';
    });
});

it('mengembalikan null bila Google menolak permintaannya', function () {
    Http::fake(['maps.googleapis.com/*' => Http::response('Tidak sah', 403)]);

    expect(app(StaticMapFetcher::class)->fetch($this->event))->toBeNull();
});

it('menyimpan peta dan mencatat pathnya ke acara', function () {
    Http::fake(['maps.googleapis.com/*' => Http::response(pngPeta(), 200)]);

    (new GenerateStaticMap($this->event->id))->handle(app(StaticMapFetcher::class));

    $path = $this->event->refresh()->static_map_path;

    expect($path)->toBe("undangan/{$this->event->invitation_id}/peta-{$this->event->id}.webp")
        ->and(Storage::disk('public')->exists($path))->toBeTrue();
});

it('tidak menimpa gambar peta yang diunggah admin', function () {
    // Admin boleh memakai tangkapan layar sendiri; job tidak boleh menggantinya
    // diam-diam hanya karena dijalankan ulang.
    $this->event->forceFill(['static_map_path' => 'unggahan/peta-manual.jpg'])->save();
    Http::fake();

    (new GenerateStaticMap($this->event->id))->handle(app(StaticMapFetcher::class));

    expect($this->event->refresh()->static_map_path)->toBe('unggahan/peta-manual.jpg');

    Http::assertNothingSent();
});

it('menimpa peta lama bila dipaksa', function () {
    Http::fake(['maps.googleapis.com/*' => Http::response(pngPeta(), 200)]);
    $this->event->forceFill(['static_map_path' => 'lama/peta.webp'])->save();
    Storage::disk('public')->put('lama/peta.webp', 'isi lama');

    (new GenerateStaticMap($this->event->id, force: true))->handle(app(StaticMapFetcher::class));

    expect($this->event->refresh()->static_map_path)->not->toBe('lama/peta.webp')
        ->and(Storage::disk('public')->exists('lama/peta.webp'))->toBeFalse();
});

it('tidak melempar error bila acaranya sudah dihapus', function () {
    Http::fake();

    (new GenerateStaticMap(999999))->handle(app(StaticMapFetcher::class));
})->throwsNoExceptions();

it('memberi tahu bila kunci belum diisi, bukan gagal diam-diam', function () {
    config(['undanganku.maps.key' => null]);

    $this->artisan('maps:fetch')
        ->expectsOutputToContain('STATIC_MAPS_KEY belum diisi')
        ->assertSuccessful();
});
