<?php

declare(strict_types=1);

use App\Enums\Antrean;
use App\Jobs\GenerateOgImage;
use App\Jobs\GenerateStaticMap;
use App\Jobs\ImportGuests;
use App\Jobs\ProcessInvitationMedia;
use App\Jobs\RecordInvitationVisit;
use App\Jobs\RenderWishBook;
use Illuminate\Contracts\Queue\ShouldQueue;
use Symfony\Component\Finder\Finder;

/*
 * Antrean yang salah eja tidak melempar galat.
 *
 * Job yang menuju antrean tanpa supervisor masuk ke Redis dan tidak
 * pernah diambil siapa pun: tanpa pengecualian, tanpa entri di
 * failed_jobs, hanya foto yang selamanya tidak punya varian atau buku
 * ucapan yang tidak pernah jadi. Satu-satunya yang memberi tahu adalah
 * pelanggan, berhari-hari kemudian. Pengujian ini menggantikannya.
 */

/** @return list<string> Antrean yang benar-benar dilayani supervisor. */
function antreanDilayani(): array
{
    $dilayani = [];

    foreach (config('horizon.defaults') as $supervisor) {
        foreach ((array) ($supervisor['queue'] ?? []) as $antrean) {
            $dilayani[] = $antrean;
        }
    }

    return array_values(array_unique($dilayani));
}

it('melayani setiap antrean yang dikenal', function () {
    expect(antreanDilayani())->toEqualCanonicalizing(Antrean::semua());
});

it('mengarahkan tiap job ke antrean yang ada supervisornya', function () {
    $tujuan = [
        ProcessInvitationMedia::class => Antrean::Media,
        GenerateOgImage::class => Antrean::Media,
        GenerateStaticMap::class => Antrean::Media,
        ImportGuests::class => Antrean::Berkas,
        RenderWishBook::class => Antrean::Berkas,
        // Pendek dan sering; sengaja di antrean yang sama dengan
        // notifikasi, bukan di belakang impor 500 tamu.
        RecordInvitationVisit::class => Antrean::Umum,
    ];

    $dilayani = antreanDilayani();

    // Konstruktor tiap job berbeda; argumennya tidak penting di sini.
    $buat = fn (string $job) => match ($job) {
        RenderWishBook::class => new RenderWishBook(1, 'x'),
        RecordInvitationVisit::class => new RecordInvitationVisit(1, null, null, null),
        default => new $job(1),
    };

    foreach ($tujuan as $job => $antrean) {
        /*
         * Diperiksa pada job yang sudah dibuat, bukan lewat properti
         * bawaan kelas: Illuminate\Bus\Queueable sudah mendeklarasikan
         * $queue, jadi mendeklarasikannya ulang di kelas job adalah
         * komposisi trait yang tidak sah — PHP mati saat memuat kelasnya,
         * tanpa keluaran sama sekali. Antreannya disetel di konstruktor.
         */
        $terpakai = $buat($job)->queue ?? Antrean::Umum->value;

        // toContain() variadik, jadi pesannya tidak bisa diselipkan di
        // sana; nama job dibawa lewat perbandingan yang eksplisit.
        expect($terpakai)->toBe($antrean->value, "$job menuju antrean yang salah");
        expect(in_array($terpakai, $dilayani, strict: true))
            ->toBeTrue("$job menuju antrean '$terpakai' yang tidak punya supervisor");
    }
});

it('tidak meninggalkan job baru tanpa antrean yang dipikirkan', function () {
    /*
     * Penjaga untuk job yang ditambahkan nanti. Bawaan Laravel adalah
     * `default`, yang untuk pekerjaan berat berarti diam-diam menahan
     * notifikasi — kegagalan yang tidak terlihat sampai hari H.
     * Daftar di bawah harus ikut diperbarui saat job baru dibuat, dan
     * itulah gunanya: memaksa pilihan antrean jadi keputusan sadar.
     */
    $diketahui = [
        'App\Jobs\GenerateOgImage',
        'App\Jobs\GenerateStaticMap',
        'App\Jobs\ImportGuests',
        'App\Jobs\ProcessInvitationMedia',
        'App\Jobs\RecordInvitationVisit',
        'App\Jobs\RenderWishBook',
    ];

    $ditemukan = [];

    foreach (Finder::create()->files()->in(app_path('Jobs'))->name('*.php') as $berkas) {
        $kelas = 'App\Jobs\\'.$berkas->getFilenameWithoutExtension();

        if (is_subclass_of($kelas, ShouldQueue::class)) {
            $ditemukan[] = $kelas;
        }
    }

    expect($ditemukan)->toEqualCanonicalizing($diketahui);
});

it('memberi worker waktu lebih panjang daripada job terlama yang dilayaninya', function () {
    /*
     * Worker yang lebih pendek memotong job di tengah jalan, dan batas
     * waktu yang dinyatakan job itu tidak pernah berlaku. RenderWishBook
     * menyatakan 900 detik untuk buku 2000 ucapan.
     */
    $supervisor = collect(config('horizon.defaults'))
        ->first(fn (array $s) => in_array(Antrean::Berkas->value, (array) $s['queue'], strict: true));

    $jobTerlama = max(
        (new RenderWishBook(1, 'x'))->timeout,
        (new ImportGuests(1))->timeout,
    );

    expect($supervisor['timeout'])->toBeGreaterThan($jobTerlama);
});

it('memberi worker media waktu lebih panjang daripada pemrosesan gambar', function () {
    $supervisor = collect(config('horizon.defaults'))
        ->first(fn (array $s) => in_array(Antrean::Media->value, (array) $s['queue'], strict: true));

    expect($supervisor['timeout'])->toBeGreaterThan((new ProcessInvitationMedia(1))->timeout);
});
