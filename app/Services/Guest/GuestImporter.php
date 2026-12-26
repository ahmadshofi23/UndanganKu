<?php

declare(strict_types=1);

namespace App\Services\Guest;

use App\Models\Guest;
use App\Models\Invitation;
use App\Services\Order\PhoneNormalizer;
use Illuminate\Support\Facades\DB;

/**
 * Mengubah tempelan teks atau CSV jadi baris tamu.
 *
 * Satu aturan yang menentukan bentuk kelas ini: duplikat **dilewati**, tidak
 * membatalkan seluruh impor (dokumen 09 §5). Admin biasanya menempel ulang
 * daftar yang sudah sebagian masuk, dan menolak 300 baris karena 3 di
 * antaranya sudah ada hanya membuat pekerjaan berulang.
 */
class GuestImporter
{
    /**
     * @return array<int, array{name: string, phone: ?string, quota: int, category: ?string}>
     */
    public function parse(string $raw): array
    {
        $rows = [];

        foreach (preg_split('/\r\n|\r|\n/', trim($raw)) ?: [] as $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            // Pemisahnya boleh koma, titik koma, atau tab — orang menempel
            // dari Excel, Notes, dan WhatsApp, dan ketiganya berbeda.
            $parts = array_map(trim(...), preg_split('/[,;\t]/', $line) ?: []);
            $name = $parts[0] ?? '';

            if ($name === '') {
                continue;
            }

            $rows[] = [
                'name' => mb_substr($name, 0, 160),
                'phone' => isset($parts[1]) && $parts[1] !== ''
                    ? PhoneNormalizer::normalize($parts[1])
                    : null,
                'quota' => isset($parts[2]) && is_numeric($parts[2])
                    ? max(1, min(20, (int) $parts[2]))
                    : 1,
                'category' => isset($parts[3]) && $parts[3] !== '' ? $parts[3] : null,
            ];
        }

        return $rows;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{imported: int, skipped: int, duplicates: array<int, string>}
     */
    public function import(Invitation $invitation, array $rows, ?int $categoryId = null): array
    {
        // Nama yang sudah ada diambil sekali, bukan satu query per baris:
        // daftar tamu bisa ratusan baris.
        $existing = $invitation->guests()->pluck('name')
            ->map(fn (string $name) => mb_strtolower(trim($name)))
            ->flip();

        $imported = 0;
        $duplicates = [];
        $categories = $invitation->guestCategories()->pluck('id', 'name');

        DB::transaction(function () use ($invitation, $rows, $categoryId, &$existing, &$imported, &$duplicates, $categories): void {
            foreach ($rows as $row) {
                $key = mb_strtolower(trim((string) $row['name']));

                if ($existing->has($key)) {
                    $duplicates[] = (string) $row['name'];

                    continue;
                }

                $invitation->guests()->create([
                    'name' => $row['name'],
                    'phone' => $row['phone'] ?? null,
                    'quota' => $row['quota'] ?? 1,
                    'category_id' => $categoryId
                        ?? ($row['category'] !== null ? $categories->get($row['category']) : null),
                    'token' => Guest::generateToken(),
                ]);

                // Ditandai segera, supaya duplikat di dalam tempelan yang
                // sama juga tertangkap — bukan hanya duplikat terhadap
                // data yang sudah ada.
                $existing->put($key, true);
                $imported++;
            }
        });

        return [
            'imported' => $imported,
            'skipped' => count($duplicates),
            'duplicates' => array_slice($duplicates, 0, 20),
        ];
    }
}
