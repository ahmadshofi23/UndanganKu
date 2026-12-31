<?php

declare(strict_types=1);

use App\Enums\MagicLinkType;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\User;
use App\Services\Invitation\IssueMagicLink;
use App\Services\Media\MediaDimensions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

/*
 * Batas sisi, bukan batas byte.
 *
 * Memori saat dekode mengikuti jumlah piksel: berkas 8000x6000 cuma 1,9 MB
 * di disk — lolos max:10240 dengan mudah — tapi butuh ~193 MB di worker.
 * Lonjakan itu tidak tertangkap memory_limit PHP maupun penjaga memori
 * Horizon, karena buffer piksel libgd dialokasikan di luar manajer memori
 * Zend. Worker hanya mati tanpa penjelasan.
 */

beforeEach(function () {
    Queue::fake();
    Storage::fake('public');
});

function portalMedia(): array
{
    $invitation = Invitation::factory()->create();
    Order::factory()->create(['invitation_id' => $invitation->id]);
    $link = app(IssueMagicLink::class)->handle($invitation, MagicLinkType::DataIntake);

    return [$invitation, $link->token];
}

// ------------------------------------------------------------------- portal

it('menolak foto yang sisinya melebihi batas', function () {
    [$invitation, $token] = portalMedia();

    $this->post("/isi/{$token}/media", [
        'collection' => 'gallery',
        'files' => [UploadedFile::fake()->image('raksasa.jpg', 8000, 6000)],
    ])->assertSessionHasErrors('files.0');

    expect($invitation->media()->count())->toBe(0);
});

it('menolak juga kalau yang kelewatan hanya sisi tingginya', function () {
    // max_width dan max_height diperiksa terpisah; foto tegak dari
    // kamera medium format bisa lolos salah satunya.
    [$invitation, $token] = portalMedia();

    $this->post("/isi/{$token}/media", [
        'collection' => 'gallery',
        'files' => [UploadedFile::fake()->image('tegak.jpg', 3000, 9000)],
    ])->assertSessionHasErrors('files.0');

    expect($invitation->media()->count())->toBe(0);
});

it('masih menerima berkas kamera full-frame 24 MP', function () {
    /*
     * Inilah yang diserahkan fotografer pernikahan, dan menolaknya
     * berarti customer harus memperkecil sendiri satu per satu.
     * 6000x4000 terukur ~114 MB di worker: berat, tapi masih muat.
     */
    [$invitation, $token] = portalMedia();

    $this->post("/isi/{$token}/media", [
        'collection' => 'gallery',
        'files' => [UploadedFile::fake()->image('fotografer.jpg', 6000, 4000)],
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect($invitation->media()->count())->toBe(1);
});

it('tetap menolak foto yang terlalu kecil', function () {
    // Batas bawah yang lama tidak boleh hilang saat batas atas ditambah.
    [, $token] = portalMedia();

    $this->post("/isi/{$token}/media", [
        'collection' => 'cover',
        'files' => [UploadedFile::fake()->image('kecil.jpg', 400, 400)],
    ])->assertSessionHasErrors('files.0');
});

// -------------------------------------------------------------------- admin

it('menolak unggahan admin yang sisinya melebihi batas', function () {
    $invitation = Invitation::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('admin.invitations.media.store', $invitation), [
            'collection' => 'gallery',
            'files' => [UploadedFile::fake()->image('raksasa.jpg', 8000, 6000)],
        ])->assertSessionHasErrors('files.0');

    expect($invitation->media()->count())->toBe(0);
});

it('membiarkan admin mengunggah berkas kecil seperti QRIS', function () {
    /*
     * Tanpa batas bawah, tidak seperti unggahan customer: QRIS yang
     * dipasang admin memang kecil, dan menolaknya tidak membantu siapa pun.
     */
    $invitation = Invitation::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('admin.invitations.media.store', $invitation), [
            'collection' => 'qris',
            'files' => [UploadedFile::fake()->image('qris.png', 400, 400)],
        ])->assertRedirect()->assertSessionHasNoErrors();

    expect($invitation->media()->count())->toBe(1);
});

// ------------------------------------------------------------------- angkanya

it('menjaga batas tetap di satu tempat', function () {
    // Kalau angkanya berubah, pesan untuk customer harus ikut berubah.
    expect(MediaDimensions::rule())
        ->toContain('max_width='.MediaDimensions::MAKS_SISI)
        ->toContain('max_height='.MediaDimensions::MAKS_SISI)
        ->toContain('min_width='.MediaDimensions::MIN_SISI)
        ->and(MediaDimensions::ruleMaksSaja())->not->toContain('min_width');
});
