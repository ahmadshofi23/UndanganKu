<?php

declare(strict_types=1);

use App\Enums\InvitationStatus;
use App\Enums\MediaCollection;
use App\Jobs\GenerateOgImage;
use App\Jobs\GenerateStaticMap;
use App\Jobs\ProcessInvitationMedia;
use App\Models\Invitation;
use App\Models\InvitationEvent;
use App\Models\InvitationPerson;
use App\Models\User;
use App\Services\Admin\PreReviewChecklist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function siapTerbit(): Invitation
{
    $invitation = Invitation::factory()->create(['status' => InvitationStatus::InProgress]);

    InvitationPerson::factory()->count(2)->for($invitation)->create();
    InvitationEvent::factory()->for($invitation)->create(['is_primary' => true]);

    $invitation->media()->create([
        'type' => 'image',
        'collection' => MediaCollection::Cover,
        'disk' => 'public',
        'path' => 'undangan/x/cover.jpg',
        'variants' => ['800' => 'undangan/x/cover-800.webp'],
        'bytes' => 1000,
        'processed_at' => now(),
    ]);

    return $invitation->fresh();
}

it('menolak permintaan review saat data belum lengkap', function () {
    $invitation = Invitation::factory()->create(['status' => InvitationStatus::InProgress]);

    $this->actingAs(User::factory()->create())
        ->post(route('admin.invitations.status', $invitation), ['status' => 'in_review'])
        ->assertSessionHasErrors('status');

    expect($invitation->fresh()->status)->toBe(InvitationStatus::InProgress);
});

it('menyebutkan apa saja yang masih kurang', function () {
    $invitation = Invitation::factory()->create();

    $blockers = app(PreReviewChecklist::class)->blockers($invitation);

    expect($blockers)->toContain('Kedua mempelai sudah diisi')
        ->and($blockers)->toContain('Minimal satu acara sudah diisi')
        ->and($blockers)->toContain('Foto sampul sudah diunggah');
});

it('meloloskan undangan yang sudah lengkap', function () {
    expect(app(PreReviewChecklist::class)->isReady(siapTerbit()))->toBeTrue();
});

it('melarang editor menerbitkan undangan', function () {
    $invitation = siapTerbit();

    $this->actingAs(User::factory()->create())
        ->post(route('admin.invitations.status', $invitation), ['status' => 'published'])
        ->assertForbidden();

    expect($invitation->fresh()->status)->not->toBe(InvitationStatus::Published);
});

it('menghitung masa aktif sejak terbit, bukan sejak pesanan', function () {
    $invitation = siapTerbit();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.invitations.status', $invitation), ['status' => 'published'])
        ->assertRedirect();

    $invitation = $invitation->fresh();

    expect($invitation->status)->toBe(InvitationStatus::Published)
        ->and($invitation->published_at)->not->toBeNull()
        ->and($invitation->expires_at->greaterThan($invitation->published_at))->toBeTrue();
});

it('menolak perubahan alamat setelah undangan terbit', function () {
    $invitation = Invitation::factory()->create([
        'status' => InvitationStatus::Published,
        'published_at' => now()->subDay(),
        'slug' => 'erna-dimas',
    ]);

    $this->actingAs(User::factory()->admin()->create())
        ->patch(route('admin.invitations.settings', $invitation), [
            'slug' => 'erna-dan-dimas',
            'locale' => 'id',
        ])
        ->assertSessionHasErrors('slug');

    // Tautan yang sudah tersebar ke tamu tidak boleh mati.
    expect($invitation->fresh()->slug)->toBe('erna-dimas');
});

it('mewajibkan tepat satu acara utama', function () {
    $invitation = siapTerbit();
    $event = $invitation->events->first();

    $this->actingAs(User::factory()->create())
        ->patch(route('admin.invitations.data', $invitation), [
            'title' => 'Undangan',
            'persons' => $invitation->persons->map(fn ($p) => [
                'id' => $p->id, 'role' => $p->role->value,
                'full_name' => $p->full_name, 'nickname' => $p->nickname,
            ])->all(),
            'events' => [
                ['id' => $event->id, 'key' => 'akad', 'name' => 'Akad', 'is_primary' => true,
                    'starts_at' => '2027-06-01T09:00', 'timezone' => 'Asia/Jakarta', 'venue_name' => 'Masjid'],
                ['id' => null, 'key' => 'resepsi', 'name' => 'Resepsi', 'is_primary' => true,
                    'starts_at' => '2027-06-01T11:00', 'timezone' => 'Asia/Jakarta', 'venue_name' => 'Gedung'],
            ],
        ])
        ->assertSessionHasErrors('events');
});

it('membuat ulang gambar pratinjau WhatsApp setiap data disimpan', function () {
    Bus::fake();

    $invitation = siapTerbit();
    $event = $invitation->events->first();

    $this->actingAs(User::factory()->create())
        ->patch(route('admin.invitations.data', $invitation), [
            'title' => 'Erna & Dimas',
            'persons' => $invitation->persons->map(fn ($p) => [
                'id' => $p->id, 'role' => $p->role->value,
                'full_name' => $p->full_name, 'nickname' => $p->nickname,
            ])->all(),
            'events' => [[
                'id' => $event->id, 'key' => 'resepsi', 'name' => 'Resepsi', 'is_primary' => true,
                'starts_at' => '2027-06-01T11:00', 'timezone' => 'Asia/Jakarta', 'venue_name' => 'Gedung',
            ]],
        ])
        ->assertRedirect();

    // Nama atau tanggal berubah berarti kartu yang sudah tersebar jadi usang.
    Bus::assertDispatched(GenerateOgImage::class);
});

it('mengambil ulang peta saat koordinat dipindah', function () {
    Bus::fake();

    $invitation = siapTerbit();
    $event = $invitation->events->first();
    $event->forceFill(['lat' => -6.2, 'lng' => 106.8])->save();

    $this->actingAs(User::factory()->create())
        ->patch(route('admin.invitations.data', $invitation), [
            'title' => 'Erna & Dimas',
            'persons' => $invitation->persons->map(fn ($p) => [
                'id' => $p->id, 'role' => $p->role->value,
                'full_name' => $p->full_name, 'nickname' => $p->nickname,
            ])->all(),
            'events' => [[
                'id' => $event->id, 'key' => 'resepsi', 'name' => 'Resepsi', 'is_primary' => true,
                'starts_at' => '2027-06-01T11:00', 'timezone' => 'Asia/Jakarta', 'venue_name' => 'Gedung',
                'lat' => -7.5, 'lng' => 110.1,
            ]],
        ])
        ->assertRedirect();

    // Peta lama menunjuk tempat yang salah — lebih buruk daripada tanpa peta.
    Bus::assertDispatched(GenerateStaticMap::class);
});

it('mengantre pemrosesan WebP setiap foto diunggah', function () {
    Queue::fake();
    Storage::fake('public');

    $invitation = Invitation::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('admin.invitations.media.store', $invitation), [
            'collection' => 'gallery',
            'files' => [
                UploadedFile::fake()->image('satu.jpg'),
                UploadedFile::fake()->image('dua.jpg'),
            ],
        ])
        ->assertRedirect();

    expect($invitation->media()->count())->toBe(2);
    Queue::assertPushed(ProcessInvitationMedia::class, 2);
});

it('menolak jenis berkas yang tidak didukung', function () {
    Storage::fake('public');

    $invitation = Invitation::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('admin.invitations.media.store', $invitation), [
            'collection' => 'gallery',
            'files' => [UploadedFile::fake()->create('virus.exe', 100)],
        ])
        ->assertSessionHasErrors('files.0');

    expect($invitation->media()->count())->toBe(0);
});

it('menyembunyikan draf dari publik tapi menampilkannya di pratinjau admin', function () {
    $invitation = siapTerbit();

    // Draf tidak boleh membocorkan keberadaannya.
    $this->get('/'.$invitation->slug)->assertNotFound();

    $this->actingAs(User::factory()->create())
        ->get(route('admin.invitations.preview', $invitation))
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private');
});

it('menolak pratinjau untuk tamu', function () {
    $this->get(route('admin.invitations.preview', siapTerbit()))->assertRedirect('/masuk');
});

// ------------------------------------------------- potongan foto di admin

it('mengubah potongan foto dari editor admin', function () {
    Queue::fake();

    $invitation = Invitation::factory()->create();
    $media = $invitation->media()->create([
        'type' => 'image',
        'collection' => MediaCollection::Gallery,
        'disk' => 'public',
        'path' => 'undangan/x/g.jpg',
        'variants' => [],
        'bytes' => 100,
    ]);

    $this->actingAs(User::factory()->create())
        ->patch(route('admin.invitations.media.update', [$invitation, $media]), [
            'crop' => ['x' => 0.1, 'y' => 0.2, 'w' => 0.5, 'h' => 0.6],
        ])->assertRedirect();

    // jsonb Postgres tidak menjaga urutan kunci.
    expect($media->refresh()->crop)
        ->toEqual(['x' => 0.1, 'y' => 0.2, 'w' => 0.5, 'h' => 0.6]);
});

it('membuat ulang varian setelah admin mengubah potongan', function () {
    Queue::fake();

    $invitation = Invitation::factory()->create();
    $media = $invitation->media()->create([
        'type' => 'image',
        'collection' => MediaCollection::Cover,
        'disk' => 'public',
        'path' => 'undangan/x/c.jpg',
        'variants' => [],
        'bytes' => 100,
    ]);

    $this->actingAs(User::factory()->create())
        ->patch(route('admin.invitations.media.update', [$invitation, $media]), [
            'crop' => ['x' => 0.0, 'y' => 0.0, 'w' => 0.5, 'h' => 0.5],
        ]);

    // Varian lama dibuat dari potongan lama, jadi harus dipaksa ulang.
    Queue::assertPushed(
        ProcessInvitationMedia::class,
        fn (ProcessInvitationMedia $job): bool => $job->mediaId === $media->id && $job->force,
    );

    // Sampul berubah berarti kartu pratinjau WhatsApp ikut digambar ulang.
    Queue::assertPushed(GenerateOgImage::class);
});

it('menolak potongan yang terlalu sempit dari admin', function () {
    Queue::fake();

    $invitation = Invitation::factory()->create();
    $media = $invitation->media()->create([
        'type' => 'image',
        'collection' => MediaCollection::Gallery,
        'disk' => 'public',
        'path' => 'undangan/x/g.jpg',
        'variants' => [],
        'bytes' => 100,
    ]);

    $this->actingAs(User::factory()->create())
        ->patch(route('admin.invitations.media.update', [$invitation, $media]), [
            'crop' => ['x' => 0.0, 'y' => 0.0, 'w' => 0.01, 'h' => 0.5],
        ])->assertSessionHasErrors('crop.w');
});

it('menolak mengubah potongan milik undangan lain', function () {
    Queue::fake();

    $invitation = Invitation::factory()->create();
    $asing = Invitation::factory()->create();
    $media = $asing->media()->create([
        'type' => 'image',
        'collection' => MediaCollection::Gallery,
        'disk' => 'public',
        'path' => 'undangan/y/g.jpg',
        'variants' => [],
        'bytes' => 100,
    ]);

    $this->actingAs(User::factory()->create())
        ->patch(route('admin.invitations.media.update', [$invitation, $media]), [
            'crop' => ['x' => 0.0, 'y' => 0.0, 'w' => 0.5, 'h' => 0.5],
        ])->assertNotFound();
});

it('mengirim potongan dan berkas asli ke editor', function () {
    $invitation = Invitation::factory()->create();
    $invitation->media()->create([
        'type' => 'image',
        'collection' => MediaCollection::Cover,
        'disk' => 'public',
        'path' => 'undangan/x/c.jpg',
        'variants' => ['800' => 'undangan/x/c-800.webp'],
        'crop' => ['x' => 0.1, 'y' => 0.1, 'w' => 0.5, 'h' => 0.5],
        'bytes' => 100,
        'processed_at' => now(),
    ]);

    $this->actingAs(User::factory()->create())
        ->get(route('admin.invitations.edit', $invitation))
        ->assertInertia(function ($page) {
            // Pemotong menggeser bingkai di atas foto utuh, bukan di atas
            // varian yang sudah dipotong.
            $page->where('media.cover.0.collection', 'cover')
                ->where('media.cover.0.crop.w', 0.5)
                ->where('media.cover.0.source_url', fn ($url) => str_contains((string) $url, 'c.jpg'));
        });
});
