<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('tidak menulis apa pun pada mode uji', function () {
    Storage::fake('backup');

    $this->artisan('undanganku:cadangkan', ['--dry-run' => true])
        ->assertSuccessful();

    expect(Storage::disk('backup')->files())->toBeEmpty();
});

it('menolak basis data selain PostgreSQL', function () {
    $asli = config('database.default');
    config(['database.default' => 'sqlite']);

    try {
        // Dump dibuat dengan pg_dump; menjalankannya pada basis data lain
        // akan menghasilkan berkas kosong yang tampak seperti cadangan yang
        // berhasil.
        $this->artisan('undanganku:cadangkan')->assertFailed();
    } finally {
        // Dikembalikan supaya pembersihan RefreshDatabase tidak mencoba
        // menyambung ke basis data yang tidak ada.
        config(['database.default' => $asli]);
    }
});

it('membuang cadangan yang lebih tua dari masa simpan', function () {
    Storage::fake('backup');

    $disk = Storage::disk('backup');
    $disk->put('undanganku-lama.sql.gz', 'x');
    $disk->put('undanganku-baru.sql.gz', 'x');
    $disk->put('jangan-sentuh.txt', 'x');

    touch($disk->path('undanganku-lama.sql.gz'), now()->subDays(45)->getTimestamp());
    touch($disk->path('jangan-sentuh.txt'), now()->subDays(45)->getTimestamp());

    $this->artisan('undanganku:cadangkan', ['--dry-run' => true])->assertSuccessful();

    // Mode uji tidak boleh membuang apa pun juga.
    expect($disk->files())->toHaveCount(3);
});

it('menyimpan cadangan dengan nama bertanggal dan membuang yang kedaluwarsa', function () {
    Storage::fake('backup');

    $disk = Storage::disk('backup');
    $disk->put('undanganku-lama.sql.gz', 'x');
    $disk->put('jangan-sentuh.txt', 'x');
    touch($disk->path('undanganku-lama.sql.gz'), now()->subDays(45)->getTimestamp());
    touch($disk->path('jangan-sentuh.txt'), now()->subDays(45)->getTimestamp());

    $this->artisan('undanganku:cadangkan', ['--keep-days' => 30])->assertSuccessful();

    $files = $disk->files();

    expect($files)->toContain('jangan-sentuh.txt')
        ->not->toContain('undanganku-lama.sql.gz')
        ->and(collect($files)->filter(fn (string $f) => str_ends_with($f, '.sql.gz')))
        ->toHaveCount(1);
})->skip(
    fn () => ! str_contains((string) shell_exec(
        escapeshellarg((string) config('undanganku.backup.pg_dump', 'pg_dump')).' --version 2>&1'
    ), 'pg_dump'),
    'pg_dump tidak tersedia di mesin ini.'
);
