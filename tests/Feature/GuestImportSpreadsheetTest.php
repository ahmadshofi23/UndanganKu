<?php

declare(strict_types=1);

use App\Enums\GuestImportStatus;
use App\Enums\MagicLinkType;
use App\Enums\OrderStatus;
use App\Jobs\ImportGuests;
use App\Models\GuestImport;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\User;
use App\Services\Guest\GuestImporter;
use App\Services\Invitation\IssueMagicLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

uses(RefreshDatabase::class);

/**
 * Tulis XLSX sungguhan, bukan tiruan.
 *
 * Yang diuji di sini justru hal-hal yang hanya muncul di berkas asli:
 * sel angka, baris judul, dan sel kosong.
 *
 * @param  array<int, array<int, mixed>>  $rows
 */
function xlsx(array $rows, string $nama = 'tamu.xlsx'): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'uji').'.xlsx';

    $writer = new Writer;
    $writer->openToFile($path);

    foreach ($rows as $row) {
        $writer->addRow(Row::fromValues($row));
    }

    $writer->close();

    return new UploadedFile($path, $nama, null, null, true);
}

function undanganTamu(): Invitation
{
    return Invitation::factory()->create();
}

// ------------------------------------------------------------- pembacaan

it('membaca nama, nomor, jumlah, dan kategori dari XLSX', function (): void {
    $file = xlsx([
        ['Ani Lestari', '081234567890', 2, 'Keluarga'],
    ]);

    $rows = app(GuestImporter::class)->parseSpreadsheet($file->getRealPath(), 'xlsx');

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['name'])->toBe('Ani Lestari')
        ->and($rows[0]['phone'])->toBe('6281234567890')
        ->and($rows[0]['quota'])->toBe(2)
        ->and($rows[0]['category'])->toBe('Keluarga');
});

it('mempertahankan koma di dalam nama', function (): void {
    /*
     * Inilah alasan baris tidak dirangkai ulang jadi teks berkoma. Gelar
     * dengan koma lazim di daftar tamu, dan merangkainya ulang akan
     * memecah satu nama jadi dua kolom.
     */
    $file = xlsx([['Bpk. Budi, S.E.', '081234567890', 1, 'Kantor']]);

    $rows = app(GuestImporter::class)->parseSpreadsheet($file->getRealPath(), 'xlsx');

    expect($rows[0]['name'])->toBe('Bpk. Budi, S.E.');
});

it('membaca nomor yang disimpan Excel sebagai angka', function (): void {
    /*
     * 081234567890 yang diketik di Excel tersimpan sebagai angka: nol
     * depannya sudah hilang di dalam berkasnya, dan tanpa penanganan
     * khusus ia terbaca "8.1234567890E+10".
     */
    $file = xlsx([['Siti', 81234567891, 1, null]]);

    $rows = app(GuestImporter::class)->parseSpreadsheet($file->getRealPath(), 'xlsx');

    expect($rows[0]['phone'])->toBe('6281234567891');
});

it('membaca jumlah orang yang tersimpan sebagai pecahan', function (): void {
    $file = xlsx([['Rudi', null, 3.0, null]]);

    $rows = app(GuestImporter::class)->parseSpreadsheet($file->getRealPath(), 'xlsx');

    expect($rows[0]['quota'])->toBe(3);
});

it('melewati baris judul', function (): void {
    // Tanpa ini, undangan pertama ditujukan kepada tamu bernama "Nama".
    $file = xlsx([
        ['Nama', 'No HP', 'Jumlah', 'Kategori'],
        ['Ani', '081234567890', 1, null],
    ]);

    $rows = app(GuestImporter::class)->parseSpreadsheet($file->getRealPath(), 'xlsx');

    expect($rows)->toHaveCount(1)->and($rows[0]['name'])->toBe('Ani');
});

it('tidak membuang baris pertama yang ternyata nama tamu', function (): void {
    $file = xlsx([
        ['Ani Lestari', '081234567890', 1, null],
        ['Budi', null, 1, null],
    ]);

    $rows = app(GuestImporter::class)->parseSpreadsheet($file->getRealPath(), 'xlsx');

    expect($rows)->toHaveCount(2)->and($rows[0]['name'])->toBe('Ani Lestari');
});

it('melewati baris kosong', function (): void {
    $file = xlsx([
        ['Ani', null, 1, null],
        ['', '', '', ''],
        ['Budi', null, 1, null],
    ]);

    $rows = app(GuestImporter::class)->parseSpreadsheet($file->getRealPath(), 'xlsx');

    expect($rows)->toHaveCount(2);
});

it('membaca hanya lembar pertama', function (): void {
    $path = tempnam(sys_get_temp_dir(), 'uji').'.xlsx';

    $writer = new Writer;
    $writer->openToFile($path);
    $writer->addRow(Row::fromValues(['Ani', null, 1, null]));
    // Buku kerja tamu biasanya punya lembar catatan atau denah meja;
    // mengimpornya diam-diam lebih buruk daripada melewatkannya.
    $writer->getCurrentSheet();
    $writer->addNewSheetAndMakeItCurrent();
    $writer->addRow(Row::fromValues(['Catatan dekorasi', null, 1, null]));
    $writer->close();

    $rows = app(GuestImporter::class)->parseSpreadsheet($path, 'xlsx');

    expect($rows)->toHaveCount(1)->and($rows[0]['name'])->toBe('Ani');
});

it('membaca CSV lewat jalur yang sama', function (): void {
    $path = tempnam(sys_get_temp_dir(), 'uji').'.csv';
    file_put_contents($path, "Nama,No HP\nAni,081234567890\n");

    $rows = app(GuestImporter::class)->parseSpreadsheet($path, 'csv');

    expect($rows)->toHaveCount(1)->and($rows[0]['phone'])->toBe('6281234567890');
});

// -------------------------------------------------------------- unggahan

it('mengimpor XLSX dari portal customer', function (): void {
    $invitation = undanganTamu();
    Order::factory()->create([
        'invitation_id' => $invitation->id,
        'status' => OrderStatus::WaitingData,
    ]);
    $token = app(IssueMagicLink::class)->handle($invitation, MagicLinkType::DataIntake)->token;

    $this->post("/isi/{$token}/tamu", [
        'file' => xlsx([
            ['Nama', 'No HP'],
            ['Ani Lestari', '081234567890'],
            ['Budi', '081234567891'],
        ]),
    ])->assertRedirect();

    expect($invitation->guests()->pluck('name')->all())
        ->toBe(['Ani Lestari', 'Budi']);
});

it('mengimpor XLSX dari admin', function (): void {
    $invitation = undanganTamu();

    $this->actingAs(User::factory()->create())
        ->post(route('admin.guests.import', $invitation), [
            'file' => xlsx([['Ani', '081234567890', 2, null]]),
        ])->assertRedirect();

    $guest = $invitation->guests()->sole();

    expect($guest->name)->toBe('Ani')->and($guest->quota)->toBe(2);
});

it('mengantrekan XLSX besar, bukan mengerjakannya di dalam permintaan', function (): void {
    Queue::fake();

    $invitation = undanganTamu();
    $rows = [];

    for ($i = 1; $i <= 150; $i++) {
        $rows[] = ["Tamu {$i}", null, 1, null];
    }

    $this->actingAs(User::factory()->create())
        ->post(route('admin.guests.import', $invitation), ['file' => xlsx($rows)]);

    Queue::assertPushed(ImportGuests::class);

    $import = GuestImport::where('invitation_id', $invitation->id)->sole();

    // Barisnya sudah di-parse saat disimpan; job tidak mem-parse ulang.
    expect($import->status)->toBe(GuestImportStatus::Pending)
        ->and($import->total)->toBe(150)
        ->and($import->rows)->toHaveCount(150);
});

it('menolak jenis berkas yang bukan daftar tamu', function (): void {
    $invitation = undanganTamu();

    $this->actingAs(User::factory()->create())
        ->post(route('admin.guests.import', $invitation), [
            'file' => UploadedFile::fake()->create('daftar.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('file');
});

it('memberi tahu ketika berkasnya tidak berisi satu baris pun', function (): void {
    $invitation = undanganTamu();

    $this->actingAs(User::factory()->create())
        ->post(route('admin.guests.import', $invitation), [
            'file' => xlsx([['Nama', 'No HP']]),
        ])->assertSessionHasErrors('raw');

    expect($invitation->guests()->count())->toBe(0);
});
