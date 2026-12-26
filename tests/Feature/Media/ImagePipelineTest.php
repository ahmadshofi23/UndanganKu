<?php

declare(strict_types=1);

use App\Enums\MediaCollection;
use App\Jobs\ProcessInvitationMedia;
use App\Models\Invitation;
use App\Models\InvitationMedia;
use App\Services\Media\ImageProcessor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');
    $this->invitation = Invitation::factory()->create();
});

/** JPEG sungguhan dengan ukuran tertentu, bukan berkas tiruan. */
function jpegBytes(int $width, int $height): string
{
    $image = imagecreatetruecolor($width, $height);
    imagefilledrectangle($image, 0, 0, $width, $height, imagecolorallocate($image, 120, 140, 90));

    ob_start();
    imagejpeg($image, null, 85);
    $bytes = (string) ob_get_clean();
    imagedestroy($image);

    return $bytes;
}

function mediaDengan(Invitation $invitation, int $width, int $height, MediaCollection $collection = MediaCollection::Cover): InvitationMedia
{
    $path = "undangan/{$invitation->id}/foto.jpg";
    Storage::disk('public')->put($path, jpegBytes($width, $height));

    return InvitationMedia::factory()->for($invitation)->create([
        'collection' => $collection,
        'disk' => 'public',
        'path' => $path,
        'variants' => [],
        'processed_at' => null,
    ]);
}

// ------------------------------------------------------------ ImageProcessor

it('membuat satu varian WebP untuk tiap lebar di config', function () {
    $hasil = app(ImageProcessor::class)->variants(
        jpegBytes(1600, 2000),
        fn (string $suffix, string $ext) => "keluaran/foto-{$suffix}.{$ext}",
        fn (string $path, string $bytes) => Storage::disk('public')->put($path, $bytes),
    );

    // PHP mengubah kunci array berupa angka jadi integer, termasuk saat
    // jsonb didekode. Pencarian dengan (string) tetap cocok.
    expect(array_keys($hasil['variants']))->toBe([400, 800, 1200])
        ->and($hasil['width'])->toBe(1600)
        ->and($hasil['height'])->toBe(2000);

    foreach ($hasil['variants'] as $path) {
        expect(Storage::disk('public')->exists($path))->toBeTrue()
            ->and($path)->toEndWith('.webp');
    }
});

it('menghasilkan berkas WebP yang sungguhan, bukan JPEG berganti nama', function () {
    app(ImageProcessor::class)->variants(
        jpegBytes(1600, 2000),
        fn (string $s, string $e) => "keluaran/foto-{$s}.{$e}",
        fn (string $p, string $b) => Storage::disk('public')->put($p, $b),
    );

    $bytes = Storage::disk('public')->get('keluaran/foto-800.webp');

    // Berkas WebP selalu diawali "RIFF" lalu "WEBP" pada offset 8.
    expect(substr($bytes, 0, 4))->toBe('RIFF')
        ->and(substr($bytes, 8, 4))->toBe('WEBP');
});

it('memberi varian lebar yang sesuai isinya', function () {
    app(ImageProcessor::class)->variants(
        jpegBytes(1600, 2000),
        fn (string $s, string $e) => "keluaran/foto-{$s}.{$e}",
        fn (string $p, string $b) => Storage::disk('public')->put($p, $b),
    );

    foreach ([400, 800, 1200] as $width) {
        $info = getimagesizefromstring(Storage::disk('public')->get("keluaran/foto-{$width}.webp"));

        expect($info[0])->toBe($width);
    }
});

it('tidak pernah memperbesar gambar yang lebih kecil dari varian', function () {
    // Foto 600px tidak boleh dipalsukan jadi varian 800 atau 1200.
    $hasil = app(ImageProcessor::class)->variants(
        jpegBytes(600, 800),
        fn (string $s, string $e) => "keluaran/kecil-{$s}.{$e}",
        fn (string $p, string $b) => Storage::disk('public')->put($p, $b),
    );

    expect(array_keys($hasil['variants']))->toBe([400]);
});

it('tetap memberi satu varian meski sumbernya sangat kecil', function () {
    // srcset tidak boleh kosong, apa pun ukuran sumbernya.
    $hasil = app(ImageProcessor::class)->variants(
        jpegBytes(200, 260),
        fn (string $s, string $e) => "keluaran/mini-{$s}.{$e}",
        fn (string $p, string $b) => Storage::disk('public')->put($p, $b),
    );

    expect($hasil['variants'])->toHaveCount(1)
        ->and(array_keys($hasil['variants']))->toBe([200]);
});

// ------------------------------------------------- ProcessInvitationMedia

it('mencatat varian dan dimensi ke basis data', function () {
    $media = mediaDengan($this->invitation, 1600, 2000);

    (new ProcessInvitationMedia($media->id))->handle(app(ImageProcessor::class));

    $media->refresh();

    expect($media->isProcessed())->toBeTrue()
        ->and($media->variants)->toHaveKeys(['400', '800', '1200'])
        ->and($media->width)->toBe(1600)
        ->and($media->height)->toBe(2000)
        ->and($media->bytes)->toBeGreaterThan(0)
        ->and($media->srcset())->toContain('400w', '800w', '1200w');
});

it('tidak mengubah atau menghapus berkas aslinya', function () {
    $media = mediaDengan($this->invitation, 1200, 1500);
    $sebelum = Storage::disk('public')->get($media->path);

    (new ProcessInvitationMedia($media->id))->handle(app(ImageProcessor::class));

    expect(Storage::disk('public')->get($media->path))->toBe($sebelum);
});

it('melewati media yang sudah diproses', function () {
    $media = mediaDengan($this->invitation, 1200, 1500);
    (new ProcessInvitationMedia($media->id))->handle(app(ImageProcessor::class));

    $waktuPertama = $media->refresh()->processed_at;

    (new ProcessInvitationMedia($media->id))->handle(app(ImageProcessor::class));

    expect($media->refresh()->processed_at->timestamp)->toBe($waktuPertama->timestamp);
});

it('memproses ulang bila dipaksa, dan membuang varian yang tidak terpakai lagi', function () {
    $media = mediaDengan($this->invitation, 1600, 2000);
    (new ProcessInvitationMedia($media->id))->handle(app(ImageProcessor::class));

    $lama = $media->refresh()->variants['1200'];

    // Daftar lebar dipersempit; varian 1200 jadi yatim.
    config(['undanganku.image_variants' => [400, 800]]);

    (new ProcessInvitationMedia($media->id, force: true))->handle(app(ImageProcessor::class));

    expect($media->refresh()->variants)->toHaveKeys(['400', '800'])
        ->and($media->variants)->not->toHaveKey('1200')
        ->and(Storage::disk('public')->exists($lama))->toBeFalse();
});

it('melewati berkas audio', function () {
    $media = InvitationMedia::factory()->for($this->invitation)->create([
        'collection' => MediaCollection::Music,
        'path' => 'lagu.mp3',
        'variants' => [],
        'processed_at' => null,
    ]);

    (new ProcessInvitationMedia($media->id))->handle(app(ImageProcessor::class));

    expect($media->refresh()->isProcessed())->toBeFalse();
});

it('tidak melempar error bila berkasnya hilang', function () {
    $media = InvitationMedia::factory()->for($this->invitation)->create([
        'collection' => MediaCollection::Cover,
        'path' => 'tidak/ada.jpg',
        'variants' => [],
        'processed_at' => null,
    ]);

    (new ProcessInvitationMedia($media->id))->handle(app(ImageProcessor::class));

    expect($media->refresh()->isProcessed())->toBeFalse();
});

it('tidak melempar error bila baris medianya sudah dihapus', function () {
    (new ProcessInvitationMedia(999999))->handle(app(ImageProcessor::class));
})->throwsNoExceptions();
