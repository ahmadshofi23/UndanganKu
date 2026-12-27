<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\GuestImportStatus;
use App\Models\GuestImport;
use App\Services\Guest\GuestImporter;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Impor tamu yang terlalu besar untuk dikerjakan di dalam satu permintaan.
 *
 * Ambangnya ada di GuestImporter::AMBANG_ANTREAN. Di bawah itu impor tetap
 * sinkron: menunggu antrean untuk 20 nama hanya menambah langkah tanpa
 * menambah apa pun.
 */
class ImportGuests implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 600;

    public function __construct(
        public readonly int $importId,
    ) {}

    public function handle(GuestImporter $importer): void
    {
        $import = GuestImport::with('invitation')->find($this->importId);

        if ($import === null || ! $import->status->isRunning()) {
            return;
        }

        $import->forceFill(['status' => GuestImportStatus::Processing])->save();

        $hasil = $importer->import(
            $import->invitation,
            $importer->parse((string) $import->raw),
            $import->category_id,
        );

        $import->forceFill([
            'status' => GuestImportStatus::Done,
            'imported' => $hasil['imported'],
            'skipped' => $hasil['skipped'],
            'duplicates' => $hasil['duplicates'],
            // Daftar mentahnya memuat nomor telepon tamu; setelah barisnya
            // jadi, menyimpannya dua kali tidak ada gunanya.
            'raw' => null,
            'finished_at' => now(),
        ])->save();
    }

    public function failed(?Throwable $e): void
    {
        GuestImport::whereKey($this->importId)->update([
            'status' => GuestImportStatus::Failed,
            /*
             * Pesan aslinya tidak ditampilkan: isinya bisa memuat potongan
             * SQL dan nama kolom, dan yang membacanya bisa saja customer.
             */
            'message' => 'Impor gagal diselesaikan. Coba tempel ulang daftarnya.',
            'finished_at' => now(),
        ]);
    }
}
