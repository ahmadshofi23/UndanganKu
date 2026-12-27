<?php

declare(strict_types=1);

use App\Enums\MagicLinkType;
use App\Enums\MediaCollection;
use App\Enums\OrderStatus;
use App\Jobs\ProcessInvitationMedia;
use App\Models\Invitation;
use App\Models\InvitationMedia;
use App\Models\Order;
use App\Services\Invitation\IssueMagicLink;
use App\Services\Media\ImageProcessor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function portalFoto(): array
{
    Storage::fake(config('undanganku.media_disk'));

    $invitation = Invitation::factory()->create();
    Order::factory()->create([
        'invitation_id' => $invitation->id,
        'status' => OrderStatus::WaitingData,
    ]);
    $token = app(IssueMagicLink::class)->handle($invitation, MagicLinkType::DataIntake)->token;

    return [$invitation, $token];
}

function fotoUji(int $w = 1600, int $h = 1200): UploadedFile
{
    return UploadedFile::fake()->image('foto.jpg', $w, $h);
}

/* Berkas sementaranya dihapus begitu objeknya lepas, jadi pegangannya
 * harus hidup sampai isinya dibaca. */
function bytesUji(int $w = 1000, int $h = 1000): string
{
    $file = fotoUji($w, $h);

    return (string) file_get_contents($file->getRealPath());
}

// ------------------------------------------------------------- prosesor

it('memotong gambar sebelum membuat varian', function (): void {
    $bytes = bytesUji();
    $ditulis = [];

    $hasil = app(ImageProcessor::class)->variants(
        sourceBytes: $bytes,
        pathFor: fn (string $s, string $e): string => "x-{$s}.{$e}",
        store: function (string $path, string $isi) use (&$ditulis): void {
            $ditulis[$path] = $isi;
        },
        crop: ['x' => 0.0, 'y' => 0.0, 'w' => 0.5, 'h' => 0.25],
    );

    // Ukuran yang dicatat adalah ukuran setelah dipotong: itu yang diwakili
    // varian, dan yang dipakai halaman menyisakan ruang.
    expect($hasil['width'])->toBe(500)->and($hasil['height'])->toBe(250);
});

it('menjepit potongan yang keluar dari bingkai gambar', function (): void {
    $bytes = bytesUji();

    $hasil = app(ImageProcessor::class)->variants(
        sourceBytes: $bytes,
        pathFor: fn (string $s, string $e): string => "x-{$s}.{$e}",
        store: function (): void {},
        crop: ['x' => 0.9, 'y' => 0.9, 'w' => 1.0, 'h' => 1.0],
    );

    expect($hasil['width'])->toBe(100)->and($hasil['height'])->toBe(100);
});

it('mengembalikan gambar utuh ketika potongannya menyusut jadi nol', function (): void {
    $bytes = bytesUji();

    // Foto tanpa potongan jauh lebih baik daripada undangan tanpa foto.
    $hasil = app(ImageProcessor::class)->variants(
        sourceBytes: $bytes,
        pathFor: fn (string $s, string $e): string => "x-{$s}.{$e}",
        store: function (): void {},
        crop: ['x' => 1.0, 'y' => 1.0, 'w' => 0.5, 'h' => 0.5],
    );

    expect($hasil['width'])->toBe(1000);
});

it('membuat varian tanpa potongan seperti sebelumnya', function (): void {
    $bytes = bytesUji(1600, 1200);

    $hasil = app(ImageProcessor::class)->variants(
        sourceBytes: $bytes,
        pathFor: fn (string $s, string $e): string => "x-{$s}.{$e}",
        store: function (): void {},
    );

    expect($hasil['width'])->toBe(1600)->and($hasil['height'])->toBe(1200);
});

// -------------------------------------------------------------- unggahan

it('menyimpan potongan yang dikirim bersama unggahan', function (): void {
    Queue::fake();
    [$invitation, $token] = portalFoto();

    $this->post("/isi/{$token}/media", [
        'collection' => 'cover',
        'files' => [fotoUji()],
        'crop' => [['x' => 0.1, 'y' => 0.2, 'w' => 0.5, 'h' => 0.6]],
    ])->assertRedirect();

    // jsonb Postgres tidak menjaga urutan kunci.
    expect($invitation->media()->sole()->crop)
        ->toEqual(['x' => 0.1, 'y' => 0.2, 'w' => 0.5, 'h' => 0.6]);
});

it('menerima unggahan tanpa potongan sama sekali', function (): void {
    Queue::fake();
    [$invitation, $token] = portalFoto();

    $this->post("/isi/{$token}/media", [
        'collection' => 'cover',
        'files' => [fotoUji()],
    ])->assertRedirect();

    expect($invitation->media()->sole()->crop)->toBeNull();
});

it('memasangkan potongan ke berkas pada urutan yang sama', function (): void {
    Queue::fake();
    [$invitation, $token] = portalFoto();

    $this->post("/isi/{$token}/media", [
        'collection' => 'gallery',
        'files' => [fotoUji(), fotoUji(), fotoUji()],
        'crop' => [null, ['x' => 0.3, 'y' => 0.0, 'w' => 0.4, 'h' => 1.0], null],
    ])->assertRedirect();

    $media = $invitation->media()->orderBy('sort_order')->get();

    expect($media[0]->crop)->toBeNull()
        ->and($media[1]->crop['x'])->toBe(0.3)
        ->and($media[2]->crop)->toBeNull();
});

it('menolak potongan di luar rentang 0 sampai 1', function (): void {
    Queue::fake();
    [, $token] = portalFoto();

    $this->post("/isi/{$token}/media", [
        'collection' => 'cover',
        'files' => [fotoUji()],
        'crop' => [['x' => -0.5, 'y' => 0.0, 'w' => 0.5, 'h' => 0.5]],
    ])->assertSessionHasErrors('crop.0.x');
});

it('menolak potongan yang terlalu sempit untuk jadi foto', function (): void {
    Queue::fake();
    [, $token] = portalFoto();

    $this->post("/isi/{$token}/media", [
        'collection' => 'cover',
        'files' => [fotoUji()],
        'crop' => [['x' => 0.0, 'y' => 0.0, 'w' => 0.01, 'h' => 0.5]],
    ])->assertSessionHasErrors('crop.0.w');
});

// ------------------------------------------------------------- ubah ulang

it('mengubah potongan foto yang sudah diunggah tanpa menyentuh berkasnya', function (): void {
    Queue::fake();
    [$invitation, $token] = portalFoto();

    $this->post("/isi/{$token}/media", ['collection' => 'cover', 'files' => [fotoUji()]]);

    $media = $invitation->media()->sole();
    $pathAwal = $media->path;

    $this->patch("/isi/{$token}/media/{$media->id}", [
        'crop' => ['x' => 0.25, 'y' => 0.25, 'w' => 0.5, 'h' => 0.5],
    ])->assertRedirect();

    expect($media->refresh()->crop['w'])->toBe(0.5)
        ->and($media->path)->toBe($pathAwal);
});

it('membuat ulang varian setelah potongan diubah', function (): void {
    [$invitation, $token] = portalFoto();

    // Barisnya dibuat langsung, bukan lewat unggahan: unggahan sudah
    // mengirim job yang sama, dan kunci uniknya akan menelan yang kedua.
    $media = InvitationMedia::factory()->for($invitation)->create([
        'collection' => MediaCollection::Cover,
    ]);

    Queue::fake();

    $this->patch("/isi/{$token}/media/{$media->id}", [
        'crop' => ['x' => 0.25, 'y' => 0.25, 'w' => 0.5, 'h' => 0.5],
    ]);

    // Varian lama dibuat dari potongan lama, jadi harus dipaksa ulang.
    Queue::assertPushed(
        ProcessInvitationMedia::class,
        fn (ProcessInvitationMedia $job): bool => $job->mediaId === $media->id && $job->force,
    );
});

it('membuang potongan ketika dikirim kosong', function (): void {
    Queue::fake();
    [$invitation, $token] = portalFoto();

    $this->post("/isi/{$token}/media", [
        'collection' => 'cover',
        'files' => [fotoUji()],
        'crop' => [['x' => 0.1, 'y' => 0.1, 'w' => 0.5, 'h' => 0.5]],
    ]);

    $media = $invitation->media()->sole();

    $this->patch("/isi/{$token}/media/{$media->id}", []);

    expect($media->refresh()->crop)->toBeNull();
});

it('menolak mengubah potongan milik undangan lain', function (): void {
    Queue::fake();
    [, $token] = portalFoto();

    $asing = InvitationMedia::factory()->create(['collection' => MediaCollection::Cover]);

    $this->patch("/isi/{$token}/media/{$asing->id}", [
        'crop' => ['x' => 0.0, 'y' => 0.0, 'w' => 0.5, 'h' => 0.5],
    ])->assertNotFound();
});

it('menghapus foto dari portal', function (): void {
    Queue::fake();
    [$invitation, $token] = portalFoto();

    $this->post("/isi/{$token}/media", ['collection' => 'cover', 'files' => [fotoUji()]]);
    $media = $invitation->media()->sole();

    $this->delete("/isi/{$token}/media/{$media->id}")->assertRedirect();

    expect($invitation->media()->count())->toBe(0);
});
