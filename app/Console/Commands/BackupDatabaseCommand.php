<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;

/**
 * Cadangan basis data terjadwal (dokumen 15 §7).
 *
 * Menulis dump terkompresi ke disk `backup`, lalu membuang yang lebih tua
 * dari masa simpan. Disk itu boleh diarahkan ke S3/R2 lewat konfigurasi:
 * cadangan yang berada di mesin yang sama dengan basis datanya tidak
 * menolong saat mesin itulah yang hilang.
 */
class BackupDatabaseCommand extends Command
{
    protected $signature = 'undanganku:cadangkan
                            {--keep-days= : Masa simpan, menimpa konfigurasi}
                            {--dry-run : Tampilkan rencananya tanpa menulis apa pun}';

    protected $description = 'Membuat cadangan basis data dan membuang yang kedaluwarsa';

    public function handle(): int
    {
        $connection = (string) config('database.default');

        if ($connection !== 'pgsql') {
            $this->error("Perintah ini hanya mendukung PostgreSQL, bukan [{$connection}].");

            return self::FAILURE;
        }

        $disk = (string) config('undanganku.backup.disk', 'backup');
        $keepDays = (int) ($this->option('keep-days') ?? config('undanganku.backup.keep_days', 30));
        $name = 'undanganku-'.now()->format('Y-m-d-His').'.sql.gz';
        $dryRun = (bool) $this->option('dry-run');

        $this->line("Cadangan: {$name} → disk [{$disk}], simpan {$keepDays} hari.");

        if ($dryRun) {
            $this->info('Mode uji: tidak ada yang ditulis.');

            return self::SUCCESS;
        }

        try {
            $dump = $this->dump($connection);
        } catch (ProcessFailedException $e) {
            /*
             * Ketidakcocokan versi adalah kegagalan yang paling sering dan
             * paling membingungkan, jadi disebut terang-terangan. Sisanya ke
             * log: pesan mentah pg_dump bisa memuat host dan nama pengguna.
             */
            $this->error(str_contains($e->getMessage(), 'server version mismatch')
                ? 'pg_dump lebih tua dari server PostgreSQL. Setel BACKUP_PG_DUMP '
                    .'ke jalur pg_dump yang versinya cocok.'
                : 'pg_dump gagal. Periksa log untuk rinciannya.');
            report($e);

            return self::FAILURE;
        }

        Storage::disk($disk)->put($name, $dump);

        $this->info('Cadangan tersimpan: '.$this->humanSize(strlen($dump)));

        $dibuang = $this->prune($disk, $keepDays);

        if ($dibuang > 0) {
            $this->line("{$dibuang} cadangan kedaluwarsa dibuang.");
        }

        return self::SUCCESS;
    }

    private function dump(string $connection): string
    {
        $config = config("database.connections.{$connection}");

        $process = new Process(
            [
                (string) config('undanganku.backup.pg_dump', 'pg_dump'),
                '--host='.$config['host'],
                '--port='.$config['port'],
                '--username='.$config['username'],
                '--dbname='.$config['database'],
                '--no-owner',
                '--no-privileges',
                '--format=plain',
            ],
            // Kata sandi lewat environment, bukan argumen: argumen terlihat
            // di daftar proses oleh siapa pun yang bisa menjalankan ps.
            env: ['PGPASSWORD' => (string) $config['password']],
            timeout: 600,
        );

        $process->mustRun();

        return (string) gzencode($process->getOutput(), 9);
    }

    /** Buang cadangan yang lebih tua dari masa simpan. */
    private function prune(string $disk, int $keepDays): int
    {
        if ($keepDays <= 0) {
            return 0;
        }

        $cutoff = now()->subDays($keepDays)->getTimestamp();
        $storage = Storage::disk($disk);
        $dibuang = 0;

        foreach ($storage->files() as $file) {
            if (! str_ends_with($file, '.sql.gz')) {
                continue;
            }

            if ($storage->lastModified($file) < $cutoff) {
                $storage->delete($file);
                $dibuang++;
            }
        }

        return $dibuang;
    }

    private function humanSize(int $bytes): string
    {
        return $bytes > 1048576
            ? round($bytes / 1048576, 1).' MB'
            : round($bytes / 1024).' KB';
    }
}
