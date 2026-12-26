<?php

declare(strict_types=1);

use App\Models\Guest;
use App\Models\GuestCategory;
use App\Models\Invitation;
use App\Models\User;
use App\Services\Guest\GuestImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('memisah baris dengan koma, titik koma, atau tab', function () {
    $rows = app(GuestImporter::class)->parse(<<<'TXT'
        Budi Santoso, 081234567890, 2, Keluarga
        Siti Aminah;08129876543;1
        Joko Widodo	08111222333	4
        TXT);

    expect($rows)->toHaveCount(3)
        ->and($rows[0]['name'])->toBe('Budi Santoso')
        ->and($rows[0]['phone'])->toBe('6281234567890')
        ->and($rows[0]['quota'])->toBe(2)
        ->and($rows[0]['category'])->toBe('Keluarga')
        ->and($rows[1]['phone'])->toBe('628129876543')
        ->and($rows[2]['quota'])->toBe(4);
});

it('melewati baris kosong dan nama kosong', function () {
    $rows = app(GuestImporter::class)->parse("Budi\n\n   \n, 0812, 2\nSiti");

    expect($rows)->toHaveCount(2);
});

it('melewati duplikat alih-alih menggagalkan seluruh impor', function () {
    $invitation = Invitation::factory()->create();
    $invitation->guests()->create(['name' => 'Budi Santoso', 'token' => Guest::generateToken(), 'quota' => 1]);

    $importer = app(GuestImporter::class);
    $result = $importer->import($invitation, $importer->parse("Budi Santoso\nSiti Aminah\nJoko Widodo"));

    expect($result['imported'])->toBe(2)
        ->and($result['skipped'])->toBe(1)
        ->and($result['duplicates'])->toBe(['Budi Santoso'])
        ->and($invitation->guests()->count())->toBe(3);
});

it('menangkap duplikat di dalam tempelan yang sama', function () {
    $invitation = Invitation::factory()->create();

    $importer = app(GuestImporter::class);
    $result = $importer->import($invitation, $importer->parse("Budi\nbudi\nBUDI"));

    // Pembandingan mengabaikan besar-kecil huruf: tiga baris ini orang yang sama.
    expect($result['imported'])->toBe(1)
        ->and($result['skipped'])->toBe(2);
});

it('memberi setiap tamu token yang unik', function () {
    $invitation = Invitation::factory()->create();

    $importer = app(GuestImporter::class);
    $importer->import($invitation, $importer->parse(implode("\n", range('A', 'T'))));

    $tokens = $invitation->guests()->pluck('token');

    expect($tokens)->toHaveCount(20)
        ->and($tokens->unique())->toHaveCount(20);
});

it('tidak mengubah token tamu saat datanya diperbarui', function () {
    $invitation = Invitation::factory()->create();
    $guest = $invitation->guests()->create(['name' => 'Budi', 'token' => Guest::generateToken(), 'quota' => 1]);
    $token = $guest->token;

    $this->actingAs(User::factory()->create())
        ->patch(route('admin.guests.update', [$invitation, $guest]), [
            'name' => 'Budi Santoso',
            'quota' => 3,
        ])
        ->assertRedirect();

    // Tautan tamu mungkin sudah tersebar; token tidak boleh berubah.
    expect($guest->fresh()->token)->toBe($token)
        ->and($guest->fresh()->name)->toBe('Budi Santoso');
});

it('menolak tamu dari undangan lain', function () {
    $invitation = Invitation::factory()->create();
    $lain = Invitation::factory()->create();
    $guest = $lain->guests()->create(['name' => 'Budi', 'token' => Guest::generateToken(), 'quota' => 1]);

    $this->actingAs(User::factory()->create())
        ->delete(route('admin.guests.destroy', [$invitation, $guest]))
        ->assertNotFound();

    expect($guest->fresh())->not->toBeNull();
});

it('aksi massal tidak menyentuh tamu undangan lain', function () {
    $invitation = Invitation::factory()->create();
    $lain = Invitation::factory()->create();

    $milikSendiri = $invitation->guests()->create(['name' => 'A', 'token' => Guest::generateToken(), 'quota' => 1]);
    $milikOrangLain = $lain->guests()->create(['name' => 'B', 'token' => Guest::generateToken(), 'quota' => 1]);

    $this->actingAs(User::factory()->create())
        ->post(route('admin.guests.bulk', $invitation), [
            'ids' => [$milikSendiri->id, $milikOrangLain->id],
            'action' => 'delete',
        ])
        ->assertRedirect();

    expect($milikSendiri->fresh())->toBeNull()
        ->and($milikOrangLain->fresh())->not->toBeNull();
});

it('menghitung perkiraan hadir dari RSVP yang hadir saja', function () {
    $invitation = Invitation::factory()->create();

    $hadir = $invitation->guests()->create(['name' => 'A', 'token' => Guest::generateToken(), 'quota' => 2]);
    $tidak = $invitation->guests()->create(['name' => 'B', 'token' => Guest::generateToken(), 'quota' => 2]);

    $invitation->rsvps()->create(['guest_id' => $hadir->id, 'name' => 'A', 'attendance' => 'hadir', 'headcount' => 2, 'is_approved' => true]);
    $invitation->rsvps()->create(['guest_id' => $tidak->id, 'name' => 'B', 'attendance' => 'tidak', 'headcount' => 0, 'is_approved' => true]);

    $this->actingAs(User::factory()->create())
        ->get(route('admin.guests.index', $invitation))
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Invitations/Guests')
            ->where('summary.headcount', 2)
            ->where('summary.hadir', 1)
            ->where('summary.tidak', 1));
});

it('menyaring tamu berdasarkan RSVP hadir', function () {
    $invitation = Invitation::factory()->create();

    $hadir = $invitation->guests()->create(['name' => 'Yang Hadir', 'token' => Guest::generateToken(), 'quota' => 1]);
    $invitation->guests()->create(['name' => 'Tanpa RSVP', 'token' => Guest::generateToken(), 'quota' => 1]);

    $invitation->rsvps()->create(['guest_id' => $hadir->id, 'name' => 'Yang Hadir', 'attendance' => 'hadir', 'headcount' => 1, 'is_approved' => true]);

    $this->actingAs(User::factory()->create())
        ->get(route('admin.guests.index', ['invitation' => $invitation, 'rsvp' => 'hadir']))
        ->assertInertia(fn ($page) => $page
            ->has('guests.data', 1)
            ->where('guests.data.0.name', 'Yang Hadir'));
});

it('mengisi placeholder pesan per tamu', function () {
    $invitation = Invitation::factory()->create();
    GuestCategory::factory()->for($invitation)->create(['name' => 'Keluarga']);
    $guest = $invitation->guests()->create(['name' => 'Budi Santoso', 'token' => Guest::generateToken(), 'quota' => 1]);

    $this->actingAs(User::factory()->create())
        ->get(route('admin.guests.message', $invitation))
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Invitations/Messages')
            ->where('guests.0.message', fn (string $message) => str_contains($message, 'Budi Santoso')
                && str_contains($message, $guest->token)
                && ! str_contains($message, '{nama}')
                && ! str_contains($message, '{link}')));
});
