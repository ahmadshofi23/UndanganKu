<?php

declare(strict_types=1);

namespace App\Services\Guest;

use App\Enums\GuestImportStatus;
use App\Jobs\ImportGuests;
use App\Models\Guest;
use App\Models\GuestImport;
use App\Models\Invitation;
use App\Services\Order\PhoneNormalizer;
use DateTimeInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\ODS\Reader as OdsReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;

/**
 * Mengubah tempelan teks, CSV, atau XLSX jadi baris tamu.
 *
 * Satu aturan yang menentukan bentuk kelas ini: duplikat **dilewati**, tidak
 * membatalkan seluruh impor (dokumen 09 §5). Admin biasanya menempel ulang
 * daftar yang sudah sebagian masuk, dan menolak 300 baris karena 3 di
 * antaranya sudah ada hanya membuat pekerjaan berulang.
 */
class GuestImporter
{
    /**
     * Di atas jumlah baris ini impor pindah ke antrean.
     *
     * Daftar tamu sungguhan bisa 500 baris, dan tiap baris berarti satu
     * INSERT: dikerjakan di dalam permintaan, impor sebesar itu menabrak
     * batas waktu PHP dan pelanggan melihatnya sebagai undangan yang rusak,
     * bukan sebagai batas yang wajar. Di bawah ambang impor tetap sinkron,
     * karena menunggu antrean untuk 20 nama hanya menambah langkah.
     */
    public const AMBANG_ANTREAN = 100;

    /**
     * Isi sel pertama yang menandakan baris judul, bukan tamu.
     *
     * Daftar yang ditulis bahasa Inggris pun sering muncul, karena
     * templat yang beredar dibuat begitu.
     */
    private const JUDUL = ['nama', 'nama tamu', 'name', 'guest', 'guest name', 'no', 'no.'];

    /**
     * Jalankan sekarang bila kecil, antrekan bila besar.
     *
     * Satu pintu untuk portal dan admin: ambang yang diputuskan dua kali
     * akan menyimpang, dan yang menyimpang di sini berarti customer dan
     * admin melihat perilaku berbeda untuk daftar yang sama.
     */
    /**
     * @param  array<int, array{name: string, phone: ?string, quota: int, category: ?string}>  $rows
     */
    public function run(
        Invitation $invitation,
        array $rows,
        ?int $categoryId = null,
        string $source = 'portal',
    ): GuestImport {
        $import = GuestImport::create([
            'invitation_id' => $invitation->id,
            'status' => GuestImportStatus::Pending,
            'source' => $source,
            'total' => count($rows),
            'category_id' => $categoryId,
            /*
             * Barisnya disimpan sudah jadi, bukan sebagai teks sumbernya.
             * Nama di daftar tamu sering mengandung koma ("Bpk. Budi,
             * S.E."); merangkainya ulang jadi teks berkoma akan memecah
             * satu nama jadi dua kolom.
             */
            'rows' => count($rows) >= self::AMBANG_ANTREAN ? $rows : null,
        ]);

        if (count($rows) >= self::AMBANG_ANTREAN) {
            ImportGuests::dispatch($import->id);

            return $import;
        }

        $hasil = $this->import($invitation, $rows, $categoryId);

        $import->forceFill([
            'status' => GuestImportStatus::Done,
            'imported' => $hasil['imported'],
            'skipped' => $hasil['skipped'],
            'duplicates' => $hasil['duplicates'],
            'message' => self::catatanKategori($hasil['categories_created']),
            'finished_at' => now(),
        ])->save();

        return $import;
    }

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

            $baris = $this->baris($parts);

            if ($baris !== null) {
                $rows[] = $baris;
            }
        }

        return $rows;
    }

    /**
     * Satu baris tamu dari kolom-kolomnya, apa pun sumbernya.
     *
     * Tempelan teks dan spreadsheet memakai aturan kolom yang sama. Kalau
     * ditulis dua kali, batas 160 karakter atau kuota 1–20 akan menyimpang
     * di salah satunya, dan yang menyimpang baru ketahuan dari daftar tamu
     * yang sudah telanjur masuk.
     *
     * @param  array<int, string>  $parts
     * @return array{name: string, phone: ?string, quota: int, category: ?string}|null
     */
    private function baris(array $parts): ?array
    {
        $name = trim($parts[0] ?? '');

        if ($name === '') {
            return null;
        }

        return [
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

    /**
     * Baca daftar tamu dari berkas spreadsheet (XLSX, ODS, atau CSV).
     *
     * Kolomnya mengikuti urutan yang sama dengan tempelan teks: nama,
     * nomor, jumlah orang, kategori. Urutan, bukan judul kolom — orang
     * menamai kolomnya "No HP", "Telepon", "WA", dan menebak-nebak judul
     * hanya memindahkan kegagalannya ke tempat yang lebih sulit dilihat.
     *
     * @return array<int, array{name: string, phone: ?string, quota: int, category: ?string}>
     */
    /**
     * Baris tamu dari apa pun yang dikirim: tempelan teks atau berkas.
     *
     * Satu pintu untuk portal dan admin. Keputusan "ini CSV atau XLSX"
     * diambil sekali di sini, bukan diulang di tiap controller: yang
     * diulang akan menyimpang, dan yang menyimpang di sini berarti berkas
     * yang sama diterima di satu tempat dan ditolak di tempat lain.
     *
     * @return array<int, array{name: string, phone: ?string, quota: int, category: ?string}>
     */
    public function rowsFrom(?string $raw, ?UploadedFile $file): array
    {
        if ($file !== null) {
            return $this->parseSpreadsheet(
                $file->getRealPath(),
                // Ekstensi asli dari nama yang diunggah: berkas sementara
                // Laravel tidak punya ekstensi sama sekali.
                $file->getClientOriginalExtension(),
            );
        }

        return $raw !== null ? $this->parse($raw) : [];
    }

    /**
     * Baca daftar tamu dari berkas spreadsheet (XLSX, ODS, atau CSV).
     *
     * Kolomnya mengikuti urutan yang sama dengan tempelan teks: nama,
     * nomor, jumlah orang, kategori. Urutan, bukan judul kolom — orang
     * menamai kolomnya "No HP", "Telepon", "WA", dan menebak-nebak judul
     * hanya memindahkan kegagalannya ke tempat yang lebih sulit dilihat.
     *
     * @return array<int, array{name: string, phone: ?string, quota: int, category: ?string}>
     */
    public function parseSpreadsheet(string $path, string $extension): array
    {
        /*
         * Pembaca dipilih dari ekstensi, bukan dari isi berkasnya.
         * Ekstensinya sudah dibatasi oleh validasi unggahan, dan menebak
         * format dari isi berkas berarti membuka berkas yang belum lolos
         * pemeriksaan apa pun.
         */
        $rows = match (mb_strtolower($extension)) {
            'xlsx' => $this->bacaLembar(new XlsxReader, $path),
            'ods' => $this->bacaLembar(new OdsReader, $path),
            default => $this->bacaLembar(new CsvReader, $path),
        };

        return $this->tanpaJudul($rows);
    }

    /**
     * Baca lembar pertama jadi baris tamu.
     *
     * Tiga pembaca itu disebut langsung, bukan lewat ReaderInterface:
     * generiknya invarian, jadi antarmukanya tidak bisa menampung
     * ketiganya sekaligus — dan ketiganya memang satu-satunya yang kita
     * dukung.
     *
     * @return array<int, array{name: string, phone: ?string, quota: int, category: ?string}>
     */
    private function bacaLembar(CsvReader|OdsReader|XlsxReader $reader, string $path): array
    {
        $reader->open($path);

        $rows = [];

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $baris = $this->baris(
                        array_values(array_map($this->teks(...), $row->toArray())),
                    );

                    if ($baris !== null) {
                        $rows[] = $baris;
                    }
                }

                /*
                 * Hanya lembar pertama. Buku kerja tamu biasanya punya
                 * lembar lain berisi catatan atau denah meja, dan
                 * mengimpornya diam-diam lebih buruk daripada
                 * melewatkannya.
                 */
                break;
            }
        } finally {
            $reader->close();
        }

        return $rows;
    }

    /**
     * Isi satu sel sebagai teks.
     *
     * Sel angka perlu penanganan sendiri: nomor 081234567890 yang diketik
     * di Excel tersimpan sebagai angka — nol depannya sudah hilang di
     * dalam berkasnya, dan tanpa ini ia terbaca "8.1234567890E+10".
     * PhoneNormalizer sudah mengembalikan awalan 62 untuk nomor tanpa nol.
     */
    private function teks(mixed $value): string
    {
        if (is_float($value)) {
            // Jumlah orang boleh pecahan di mata Excel (1.0); nomor telepon
            // tidak pernah. Keduanya aman dicetak tanpa notasi ilmiah.
            return rtrim(rtrim(number_format($value, 4, '.', ''), '0'), '.');
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (! is_scalar($value)) {
            return '';
        }

        return trim((string) $value);
    }

    /**
     * Buang baris judul kalau ada.
     *
     * Hampir setiap daftar tamu dari spreadsheet punya baris judul, dan
     * tanpa ini undangan pertama yang dibuat akan ditujukan kepada tamu
     * bernama "Nama".
     *
     * @param  array<int, array{name: string, phone: ?string, quota: int, category: ?string}>  $rows
     * @return array<int, array{name: string, phone: ?string, quota: int, category: ?string}>
     */
    private function tanpaJudul(array $rows): array
    {
        if ($rows === []) {
            return $rows;
        }

        $pertama = mb_strtolower($rows[0]['name']);

        return in_array($pertama, self::JUDUL, true) ? array_slice($rows, 1) : $rows;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{imported: int, skipped: int, duplicates: array<int, string>, categories_created: array<int, string>}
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
        $dibuat = [];

        /*
         * Dipetakan dengan huruf kecil. Satu daftar tamu menulis
         * "Keluarga", "keluarga" dan "KELUARGA" untuk hal yang sama,
         * dan pencocokan persis huruf memecahnya jadi tiga kategori
         * yang kelihatan kembar di penyaring daftar tamu.
         */
        $categories = $invitation->guestCategories()
            ->pluck('id', 'name')
            ->mapWithKeys(fn (int $id, string $nama) => [mb_strtolower($nama) => $id])
            ->all();

        $urutan = (int) $invitation->guestCategories()->max('sort_order');

        DB::transaction(function () use ($invitation, $rows, $categoryId, &$existing, &$imported, &$duplicates, &$categories, &$urutan, &$dibuat): void {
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
                    'category_id' => $categoryId ?? $this->kategoriId(
                        $invitation,
                        $row['category'] ?? null,
                        $categories,
                        $urutan,
                        $dibuat,
                    ),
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
            'categories_created' => $dibuat,
        ];
    }

    /**
     * Id kategori untuk satu baris, dibuat kalau belum ada.
     *
     * Impor ini satu-satunya pintu pembuat kategori — tidak ada layar
     * pengelolanya di mana pun. Kalau nama yang belum terdaftar dibuang
     * diam-diam, kolom kategori yang dijanjikan di layar impor tidak
     * akan pernah terisi untuk pelanggan sungguhan, dan penyaring
     * kategori di daftar tamu ikut kosong selamanya.
     *
     * @param  array<string, int>  $peta
     * @param  array<int, string>  $dibuat
     */
    private function kategoriId(
        Invitation $invitation,
        ?string $nama,
        array &$peta,
        int &$urutan,
        array &$dibuat,
    ): ?int {
        $nama = $nama !== null ? mb_substr(trim($nama), 0, 60) : '';

        if ($nama === '') {
            return null;
        }

        $kunci = mb_strtolower($nama);

        if (isset($peta[$kunci])) {
            return $peta[$kunci];
        }

        $kategori = $invitation->guestCategories()->create([
            'name' => $nama,
            'sort_order' => ++$urutan,
        ]);

        $peta[$kunci] = $kategori->id;
        $dibuat[] = $nama;

        return $kategori->id;
    }

    /**
     * Catatan untuk admin tentang kategori yang baru terbentuk.
     *
     * Dikatakan, bukan dibiarkan: yang diam-diam berubah di daftar
     * kategori akan ditemukan jauh belakangan, saat penyaringnya
     * dipakai dan isinya ternyata tidak seperti yang diingat.
     *
     * @param  array<int, string>  $dibuat
     */
    public static function catatanKategori(array $dibuat): ?string
    {
        return $dibuat === []
            ? null
            : 'Kategori baru dibuat: '.implode(', ', $dibuat).'.';
    }
}
