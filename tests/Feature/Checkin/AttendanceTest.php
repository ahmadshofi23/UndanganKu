<?php

declare(strict_types=1);

use App\Enums\Attendance;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Guest;
use App\Models\GuestCategory;
use App\Models\GuestCheckin;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\Package;
use App\Models\Rsvp;
use App\Models\User;
use App\Services\Checkin\AttendanceExport;
use App\Services\Checkin\AttendanceReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OpenSpout\Reader\XLSX\Reader;

uses(RefreshDatabase::class);

function undanganHadir(bool $fitur = true): Invitation
{
    $invitation = Invitation::factory()->create();

    $order = Order::factory()->create([
        'invitation_id' => $invitation->id,
        'status' => OrderStatus::Published,
        'package_id' => Package::factory()->create(['features' => ['qr_checkin' => $fitur]])->id,
    ]);

    $invitation->forceFill(['order_id' => $order->id])->save();

    return $invitation->fresh();
}

function hadirkan(Guest $guest, int $headcount = 1, ?string $oleh = 'Nabila'): GuestCheckin
{
    return GuestCheckin::create([
        'guest_id' => $guest->id,
        'checked_in_at' => now(),
        'checked_in_by' => $oleh,
        'headcount' => $headcount,
    ]);
}

function jawab(Guest $guest, Attendance $attendance, int $headcount = 1): Rsvp
{
    return Rsvp::create([
        'invitation_id' => $guest->invitation_id,
        'guest_id' => $guest->id,
        'name' => $guest->name,
        'attendance' => $attendance,
        'headcount' => $headcount,
        'is_approved' => true,
    ]);
}

function adminUji(): User
{
    return User::factory()->create(['role' => UserRole::Admin]);
}

// ------------------------------------------------------------- ringkasan

it('menghitung tamu hadir dan jumlah orangnya', function (): void {
    $inv = undanganHadir();
    $a = Guest::factory()->for($inv)->create(['quota' => 2]);
    $b = Guest::factory()->for($inv)->create(['quota' => 3]);
    Guest::factory()->for($inv)->create(['quota' => 1]);

    hadirkan($a, 2);
    hadirkan($b, 1);

    $angka = app(AttendanceReport::class)->summary($inv);

    expect($angka['invited'])->toBe(3)
        ->and($angka['checked_in'])->toBe(2)
        ->and($angka['headcount'])->toBe(3)
        ->and($angka['quota'])->toBe(6);
});

it('menghitung tamu yang menyatakan hadir tapi belum datang', function (): void {
    $inv = undanganHadir();
    $datang = Guest::factory()->for($inv)->create();
    $belum = Guest::factory()->for($inv)->create();
    $tidakHadir = Guest::factory()->for($inv)->create();

    jawab($datang, Attendance::Hadir);
    jawab($belum, Attendance::Hadir);
    jawab($tidakHadir, Attendance::Tidak);
    hadirkan($datang);

    /*
     * Angka paling berguna saat acara berjalan: kursi yang sudah
     * disiapkan tapi masih kosong.
     */
    expect(app(AttendanceReport::class)->summary($inv)['expected_absent'])->toBe(1);
});

it('menghitung tamu yang datang tanpa menyatakan hadir', function (): void {
    $inv = undanganHadir();
    $tanpaRsvp = Guest::factory()->for($inv)->create();
    $bilangTidak = Guest::factory()->for($inv)->create();
    $bilangHadir = Guest::factory()->for($inv)->create();

    jawab($bilangTidak, Attendance::Tidak);
    jawab($bilangHadir, Attendance::Hadir);
    hadirkan($tanpaRsvp);
    hadirkan($bilangTidak);
    hadirkan($bilangHadir);

    // Dua ini yang membuat katering meleset.
    expect(app(AttendanceReport::class)->summary($inv)['unexpected'])->toBe(2);
});

it('memecah kehadiran per kategori tamu', function (): void {
    $inv = undanganHadir();
    $keluarga = GuestCategory::factory()->for($inv)->create(['name' => 'Keluarga']);
    $a = Guest::factory()->for($inv)->create(['category_id' => $keluarga->id]);
    Guest::factory()->for($inv)->create(['category_id' => $keluarga->id]);
    $tanpa = Guest::factory()->for($inv)->create(['category_id' => null]);

    hadirkan($a, 2);
    hadirkan($tanpa, 1);

    $baris = collect(app(AttendanceReport::class)->byCategory($inv));

    expect($baris->firstWhere('name', 'Keluarga'))
        ->toMatchArray(['invited' => 2, 'checked_in' => 1, 'headcount' => 2])
        ->and($baris->firstWhere('name', 'Tanpa kategori'))
        ->toMatchArray(['invited' => 1, 'checked_in' => 1]);
});

it('mengurutkan tamu yang baru datang dari yang paling akhir', function (): void {
    $inv = undanganHadir();
    $lama = Guest::factory()->for($inv)->create(['name' => 'Datang Duluan']);
    $baru = Guest::factory()->for($inv)->create(['name' => 'Datang Belakangan']);

    hadirkan($lama)->forceFill(['checked_in_at' => now()->subHour()])->save();
    hadirkan($baru);

    $recent = app(AttendanceReport::class)->recent($inv);

    expect($recent[0]['name'])->toBe('Datang Belakangan')
        ->and($recent[0]['by'])->toBe('Nabila');
});

// ---------------------------------------------------------------- layar

it('menampilkan layar kehadiran kepada admin', function (): void {
    $inv = undanganHadir();
    $tamu = Guest::factory()->for($inv)->create(['name' => 'Budi Santoso']);
    hadirkan($tamu, 2);

    $props = $this->actingAs(adminUji())
        ->get(route('admin.attendance.index', $inv))
        ->assertOk()
        ->inertiaProps();

    expect($props['summary']['checked_in'])->toBe(1)
        ->and($props['recent'][0]['name'])->toBe('Budi Santoso');
});

it('memberikan angka terbaru lewat endpoint polling', function (): void {
    $inv = undanganHadir();
    $tamu = Guest::factory()->for($inv)->create();

    $admin = adminUji();

    $this->actingAs($admin)->getJson(route('admin.attendance.data', $inv))
        ->assertOk()
        ->assertJsonPath('data.summary.checked_in', 0);

    hadirkan($tamu, 3);

    $this->actingAs($admin)->getJson(route('admin.attendance.data', $inv))
        ->assertJsonPath('data.summary.checked_in', 1)
        ->assertJsonPath('data.summary.headcount', 3);
});

it('menolak layar kehadiran untuk yang bukan admin', function (): void {
    $inv = undanganHadir();

    $this->get(route('admin.attendance.index', $inv))->assertRedirect();
});

it('menautkan layar kehadiran dari halaman tamu hanya bila paketnya memuatnya', function (): void {
    $dengan = undanganHadir();
    $tanpa = undanganHadir(fitur: false);
    $admin = adminUji();

    $a = $this->actingAs($admin)->get(route('admin.guests.index', $dengan))->inertiaProps();
    $b = $this->actingAs($admin)->get(route('admin.guests.index', $tanpa))->inertiaProps();

    expect($a['invitation']['attendance_url'])->toBe(route('admin.attendance.index', $dengan))
        ->and($b['invitation']['attendance_url'])->toBeNull();
});

// --------------------------------------------------------------- ekspor

it('mengekspor daftar hadir sebagai XLSX yang bisa dibaca kembali', function (): void {
    $inv = undanganHadir();
    $kategori = GuestCategory::factory()->for($inv)->create(['name' => 'Keluarga']);
    $hadir = Guest::factory()->for($inv)->create([
        'name' => 'Bpk. Budi, S.E.',
        'category_id' => $kategori->id,
        'table_number' => 'A-12',
        'quota' => 2,
        'phone' => '6281234567890',
    ]);
    $absen = Guest::factory()->for($inv)->create(['name' => 'Siti Aminah', 'quota' => 1]);

    jawab($hadir, Attendance::Hadir, 2);
    jawab($absen, Attendance::Hadir, 1);
    hadirkan($hadir, 2, 'Nabila');

    $path = tempnam(sys_get_temp_dir(), 'uji_').'.xlsx';
    app(AttendanceExport::class)->write($inv, $path);

    $baris = [];
    $reader = new Reader;
    $reader->open($path);
    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $baris[] = $row->toArray();
        }
        break;
    }
    $reader->close();
    unlink($path);

    expect($baris[0][0])->toBe('Nama')
        ->and($baris)->toHaveCount(3);

    // Nama berkoma harus utuh satu sel, bukan terpecah dua kolom.
    expect($baris[1][0])->toBe('Bpk. Budi, S.E.')
        ->and($baris[1][1])->toBe('Keluarga')
        ->and($baris[1][2])->toBe('A-12')
        ->and($baris[1][6])->toBe('Ya')
        ->and($baris[1][8])->toBe(2)
        ->and($baris[1][9])->toBe('Nabila')
        ->and($baris[1][10])->toBe('6281234567890');

    // Yang belum datang tetap ikut: daftar hadir juga dipakai untuk
    // melihat siapa yang tidak jadi datang.
    expect($baris[2][0])->toBe('Siti Aminah')
        ->and($baris[2][6])->toBe('Tidak')
        ->and($baris[2][7])->toBe('');
});

it('tidak menulis nama berawalan sama dengan sebagai rumus', function (): void {
    $inv = undanganHadir();
    Guest::factory()->for($inv)->create(['name' => '=SUM(A1:A9)']);

    $path = tempnam(sys_get_temp_dir(), 'uji_').'.xlsx';
    app(AttendanceExport::class)->write($inv, $path);

    $isi = file_get_contents($path);
    unlink($path);

    /*
     * Tanpa detectFormulas: false, isinya hilang di mata yang membuka
     * berkas, dan di Excel sebagian rumus berjalan sendiri saat dibuka.
     */
    expect($isi)->not->toContain('<f>');
});

it('mengunduh ekspor dengan nama berkas yang menyebut undangannya', function (): void {
    $inv = undanganHadir();
    Guest::factory()->for($inv)->create();

    $res = $this->actingAs(adminUji())
        ->get(route('admin.attendance.export', $inv))
        ->assertOk();

    expect($res->headers->get('content-disposition'))
        ->toContain('daftar-hadir-'.$inv->slug)
        ->and($res->headers->get('content-type'))
        ->toContain('spreadsheetml');
});

it('tidak mengekspor daftar hadir untuk yang bukan admin', function (): void {
    $inv = undanganHadir();

    $this->get(route('admin.attendance.export', $inv))->assertRedirect();
});
