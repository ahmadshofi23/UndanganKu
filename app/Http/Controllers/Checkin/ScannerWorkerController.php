<?php

declare(strict_types=1);

namespace App\Http\Controllers\Checkin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Vite;

/**
 * Service worker pemindai, disajikan dari rute supaya daftar asetnya
 * selalu cocok dengan build yang sedang berjalan (dokumen 11).
 *
 * Nama berkas aset Vite ber-hash. Kalau daftar itu ditulis tangan di
 * berkas statis, rilis berikutnya akan menyimpan aset yang sudah tidak
 * ada, dan petugas memakai pemindai versi lama tanpa tahu.
 */
class ScannerWorkerController extends Controller
{
    private const ENTRIES = [
        'resources/css/scanner.css',
        'resources/js/scanner/index.js',
    ];

    public function __invoke(): Response
    {
        $assets = $this->assets();

        return response()
            ->view('checkin.sw', [
                // Versi = sidik jari daftar aset. Berubah hanya kalau
                // salah satu berkasnya berubah, jadi cache tidak dibuang
                // tanpa alasan di tiap penyebaran.
                'version' => substr(hash('xxh128', implode('|', $assets)), 0, 12),
                'assets' => $assets,
            ])
            ->header('Content-Type', 'application/javascript');
    }

    /**
     * Berkas yang harus tersedia luring.
     *
     * @return array<int, string>
     */
    private function assets(): array
    {
        $assets = [];

        foreach (self::ENTRIES as $entry) {
            $assets[] = Vite::asset($entry);

            /*
             * Potongan yang diimpor ikut dibawa. Pembaca QR cadangan
             * (jsQR) adalah impor dinamis, dan ponsel tanpa
             * BarcodeDetector tidak bisa memindai tanpanya — mengambilnya
             * baru saat sinyal mati sudah terlambat.
             */
            foreach ($this->chunks($entry) as $chunk) {
                $assets[] = $chunk;
            }
        }

        return array_values(array_unique($assets));
    }

    /**
     * @return array<int, string>
     */
    private function chunks(string $entry): array
    {
        $manifestPath = public_path('build/manifest.json');

        if (! is_file($manifestPath)) {
            return [];
        }

        /** @var array<string, array<string, mixed>> $manifest */
        $manifest = json_decode((string) file_get_contents($manifestPath), true) ?: [];
        $base = rtrim((string) config('app.url'), '/');
        $hasil = [];

        /** @var array<int, string> $keys */
        $keys = array_merge(
            (array) ($manifest[$entry]['imports'] ?? []),
            (array) ($manifest[$entry]['dynamicImports'] ?? []),
        );

        foreach ($keys as $key) {
            if (isset($manifest[$key]['file'])) {
                $hasil[] = $base.'/build/'.$manifest[$key]['file'];
            }
        }

        return $hasil;
    }
}
