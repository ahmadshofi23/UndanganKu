<?php

declare(strict_types=1);

use App\Enums\GuestImportStatus;
use App\Enums\MagicLinkType;
use App\Enums\OrderStatus;
use App\Jobs\ImportGuests;
use App\Models\Guest;
use App\Models\GuestImport;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\User;
use App\Services\Guest\GuestImporter;
use App\Services\Invitation\IssueMagicLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

function daftar(int $berapa, string $awalan = 'Tamu'): string
{
    return collect(range(1, $berapa))
        ->map(fn (int $i): string => "{$awalan} {$i}, 0812345678{$i}")
        ->implode("\n");
}

/** run() menerima baris yang sudah di-parse, apa pun sumbernya. */
function baris(int $n, string $prefix = 'Tamu'): array
{
    return app(GuestImporter::class)->parse(daftar($n, $prefix));
}

function tokenPortal(Invitation $invitation): string
{
    Order::factory()->create([
        'invitation_id' => $invitation->id,
        'status' => OrderStatus::WaitingData,
    ]);

    return app(IssueMagicLink::class)->handle($invitation, MagicLinkType::DataIntake)->token;
}

// --------------------------------------------------------------- ambang

it('mengerjakan daftar kecil langsung, tanpa antrean', function (): void {
    Queue::fake();
    $invitation = Invitation::factory()->create();

    $import = app(GuestImporter::class)->run($invitation, baris(5));

    Queue::assertNotPushed(ImportGuests::class);

    expect($import->status)->toBe(GuestImportStatus::Done)
        ->and($import->imported)->toBe(5)
        ->and($invitation->guests()->count())->toBe(5);
});

it('mengantrekan daftar yang mencapai ambang', function (): void {
    Queue::fake();
    $invitation = Invitation::factory()->create();

    $import = app(GuestImporter::class)->run($invitation, baris(GuestImporter::AMBANG_ANTREAN));

    Queue::assertPushed(
        ImportGuests::class,
        fn (ImportGuests $job): bool => $job->importId === $import->id,
    );

    expect($import->status)->toBe(GuestImportStatus::Pending)
        ->and($import->total)->toBe(GuestImporter::AMBANG_ANTREAN)
        // Belum satu pun tamu masuk: pekerjaannya milik job.
        ->and($invitation->guests()->count())->toBe(0);
});

it('menyimpan baris hanya untuk impor yang diantrekan', function (): void {
    Queue::fake();
    $invitation = Invitation::factory()->create();

    $kecil = app(GuestImporter::class)->run($invitation, baris(5));
    $besar = app(GuestImporter::class)->run($invitation, baris(150, 'Besar'));

    expect($kecil->rows)->toBeNull()->and($besar->rows)->not->toBeNull();
});

// ------------------------------------------------------------------ job

it('memasukkan seluruh baris saat job dijalankan', function (): void {
    $invitation = Invitation::factory()->create();
    $import = app(GuestImporter::class)->run($invitation, baris(120));

    app(ImportGuests::class, ['importId' => $import->id])->handle(app(GuestImporter::class));

    expect($invitation->guests()->count())->toBe(120)
        ->and($import->refresh()->status)->toBe(GuestImportStatus::Done)
        ->and($import->imported)->toBe(120)
        ->and($import->finished_at)->not->toBeNull();
});

it('membuang baris setelah selesai', function (): void {
    $invitation = Invitation::factory()->create();
    $import = app(GuestImporter::class)->run($invitation, baris(120));

    app(ImportGuests::class, ['importId' => $import->id])->handle(app(GuestImporter::class));

    // Daftar itu memuat nomor telepon tamu; tidak ada gunanya disimpan dua kali.
    expect($import->refresh()->rows)->toBeNull();
});

it('melewati nama yang sudah ada, bukan membatalkan seluruh impor', function (): void {
    $invitation = Invitation::factory()->create();
    Guest::factory()->for($invitation)->create(['name' => 'Tamu 7']);

    $import = app(GuestImporter::class)->run($invitation, baris(120));
    app(ImportGuests::class, ['importId' => $import->id])->handle(app(GuestImporter::class));

    expect($import->refresh()->imported)->toBe(119)
        ->and($import->skipped)->toBe(1)
        ->and($import->duplicates)->toBe(['Tamu 7']);
});

it('tidak mengerjakan ulang impor yang sudah selesai', function (): void {
    $invitation = Invitation::factory()->create();
    $import = app(GuestImporter::class)->run($invitation, baris(120));

    app(ImportGuests::class, ['importId' => $import->id])->handle(app(GuestImporter::class));
    app(ImportGuests::class, ['importId' => $import->id])->handle(app(GuestImporter::class));

    expect($invitation->guests()->count())->toBe(120);
});

it('menandai gagal tanpa membocorkan pesan aslinya', function (): void {
    $invitation = Invitation::factory()->create();
    $import = GuestImport::create([
        'invitation_id' => $invitation->id,
        'status' => GuestImportStatus::Pending,
        'source' => 'admin',
        'total' => 120,
        'rows' => app(GuestImporter::class)->parse(daftar(120)),
    ]);

    (new ImportGuests($import->id))->failed(new RuntimeException('SQLSTATE[23505] kolom guests.token'));

    expect($import->refresh()->status)->toBe(GuestImportStatus::Failed)
        ->and($import->message)->not->toContain('SQLSTATE');
});

// -------------------------------------------------------------- endpoint

it('memberi tahu customer bahwa daftar besarnya diproses di latar belakang', function (): void {
    Queue::fake();
    $invitation = Invitation::factory()->create();
    $token = tokenPortal($invitation);

    $this->post("/isi/{$token}/tamu", ['raw' => daftar(150)])
        ->assertRedirect()
        ->assertSessionHas('success', fn (string $pesan): bool => str_contains($pesan, 'latar belakang'));

    Queue::assertPushed(ImportGuests::class);
});

it('tetap memberi hasil seketika untuk daftar kecil dari portal', function (): void {
    Queue::fake();
    $invitation = Invitation::factory()->create();
    $token = tokenPortal($invitation);

    $this->post("/isi/{$token}/tamu", ['raw' => daftar(5)])
        ->assertSessionHas('success', fn (string $pesan): bool => str_contains($pesan, '5 tamu ditambahkan'));
});

it('mengantrekan dari admin dengan kategori yang dipilih', function (): void {
    Queue::fake();
    $invitation = Invitation::factory()->create();
    $kategori = $invitation->guestCategories()->create(['name' => 'Keluarga', 'sort_order' => 1]);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.guests.import', $invitation->slug), [
            'raw' => daftar(150),
            'category_id' => $kategori->id,
        ])->assertRedirect();

    expect(GuestImport::latest('id')->first())
        ->source->toBe('admin')
        ->category_id->toBe($kategori->id);
});

it('menampilkan impor yang sedang berjalan di halaman tamu admin', function (): void {
    Queue::fake();
    $invitation = Invitation::factory()->create();
    app(GuestImporter::class)->run($invitation, baris(150), null, 'admin');

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.guests.index', $invitation->slug))
        ->assertInertia(fn ($page) => $page
            ->where('import.running', true)
            ->where('import.total', 150));
});

it('menyembunyikan impor yang sudah lama selesai', function (): void {
    $invitation = Invitation::factory()->create();
    app(GuestImporter::class)->run($invitation, baris(5));

    GuestImport::query()->update(['finished_at' => now()->subHours(2)]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.guests.index', $invitation->slug))
        ->assertInertia(fn ($page) => $page->where('import', null));
});
