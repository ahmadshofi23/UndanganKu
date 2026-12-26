<?php

declare(strict_types=1);

use App\Enums\MediaCollection;
use App\Jobs\GenerateOgImage;
use App\Models\Invitation;
use App\Models\InvitationEvent;
use App\Models\InvitationMedia;
use App\Models\InvitationPerson;
use App\Services\Media\OgImageRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');

    $this->invitation = Invitation::factory()->create();
    InvitationPerson::factory()->for($this->invitation)->create(['nickname' => 'Ayu']);
    InvitationPerson::factory()->for($this->invitation)->create(['nickname' => 'Rizky']);
});

function denganSampul(Invitation $invitation): InvitationMedia
{
    $path = "undangan/{$invitation->id}/cover.jpg";

    $image = imagecreatetruecolor(1200, 1500);
    imagefilledrectangle($image, 0, 0, 1200, 1500, imagecolorallocate($image, 90, 110, 70));
    ob_start();
    imagejpeg($image, null, 85);
    Storage::disk('public')->put($path, (string) ob_get_clean());
    imagedestroy($image);

    return InvitationMedia::factory()->for($invitation)->create([
        'collection' => MediaCollection::Cover,
        'disk' => 'public',
        'path' => $path,
    ]);
}

it('membuat gambar OG berukuran tepat 1200x630', function () {
    denganSampul($this->invitation);

    (new GenerateOgImage($this->invitation->id))->handle(app(OgImageRenderer::class));

    $path = $this->invitation->refresh()->og_image_path;

    expect($path)->not->toBeNull();

    $info = getimagesizefromstring(Storage::disk('public')->get($path));

    expect($info[0])->toBe(1200)
        ->and($info[1])->toBe(630);
});

it('membuat JPEG, bukan WebP', function () {
    // Perayap WhatsApp dan Telegram belum andal membaca WebP di og:image.
    denganSampul($this->invitation);

    (new GenerateOgImage($this->invitation->id))->handle(app(OgImageRenderer::class));

    $path = $this->invitation->refresh()->og_image_path;
    $bytes = Storage::disk('public')->get($path);

    expect($path)->toEndWith('.jpg')
        ->and(getimagesizefromstring($bytes)[2])->toBe(IMAGETYPE_JPEG);
});

it('tetap membuat gambar meski undangan belum punya sampul', function () {
    (new GenerateOgImage($this->invitation->id))->handle(app(OgImageRenderer::class));

    $path = $this->invitation->refresh()->og_image_path;

    expect($path)->not->toBeNull()
        ->and(getimagesizefromstring(Storage::disk('public')->get($path))[0])->toBe(1200);
});

it('memakai nama berkas baru tiap kali dibuat ulang', function () {
    // Facebook dan WhatsApp meng-cache og:image per URL; path yang sama akan
    // menyajikan gambar lama berhari-hari setelah datanya berubah.
    denganSampul($this->invitation);

    (new GenerateOgImage($this->invitation->id))->handle(app(OgImageRenderer::class));
    $pertama = $this->invitation->refresh()->og_image_path;

    $this->travel(2)->seconds();

    (new GenerateOgImage($this->invitation->id))->handle(app(OgImageRenderer::class));
    $kedua = $this->invitation->refresh()->og_image_path;

    expect($kedua)->not->toBe($pertama);
});

it('membuang gambar OG yang lama agar tidak menumpuk', function () {
    denganSampul($this->invitation);

    (new GenerateOgImage($this->invitation->id))->handle(app(OgImageRenderer::class));
    $pertama = $this->invitation->refresh()->og_image_path;

    $this->travel(2)->seconds();
    (new GenerateOgImage($this->invitation->id))->handle(app(OgImageRenderer::class));

    expect(Storage::disk('public')->exists($pertama))->toBeFalse()
        ->and(Storage::disk('public')->exists($this->invitation->refresh()->og_image_path))->toBeTrue();
});

it('tetap jalan bila berkas font tidak tersedia', function () {
    // Gambar tanpa teks masih jauh lebih baik daripada tidak punya og:image.
    config([
        'undanganku.og_font_display' => '/tidak/ada.ttf',
        'undanganku.og_font_body' => '/tidak/ada.ttf',
    ]);

    denganSampul($this->invitation);

    (new GenerateOgImage($this->invitation->id))->handle(app(OgImageRenderer::class));

    expect($this->invitation->refresh()->og_image_path)->not->toBeNull();
});

it('tidak melempar error bila undangannya sudah dihapus', function () {
    (new GenerateOgImage(999999))->handle(app(OgImageRenderer::class));
})->throwsNoExceptions();

it('menggambar nama dan tanggal ke dalam kartunya', function () {
    // Tidak bisa membaca teks dari piksel, tapi bisa dibuktikan bahwa teks
    // memang digambar: kartu dengan teks berbeda dari kartu tanpa teks.
    denganSampul($this->invitation);
    InvitationEvent::factory()->for($this->invitation)->create(['is_primary' => true]);

    $renderer = app(OgImageRenderer::class);
    $sampul = Storage::disk('public')->get("undangan/{$this->invitation->id}/cover.jpg");

    $denganTeks = $renderer->render($this->invitation->fresh(['persons', 'events', 'eventType']), $sampul);

    config(['undanganku.og_font_display' => '/tidak/ada.ttf']);
    $tanpaTeks = $renderer->render($this->invitation->fresh(['persons', 'events', 'eventType']), $sampul);

    expect($denganTeks)->not->toBe($tanpaTeks)
        ->and(strlen($denganTeks))->toBeGreaterThan(strlen($tanpaTeks));
});
