<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\Antrean;
use App\Enums\MediaCollection;
use App\Models\InvitationMedia;
use App\Services\Media\ImageProcessor;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Membuat varian 400/800/1200 dalam WebP untuk satu berkas media.
 *
 * Dijalankan di antrean karena foto pelanggan bisa 6000px dan memakan waktu
 * beberapa detik; halaman unggah tidak boleh menunggunya. Sampai job ini
 * selesai, `variants` kosong dan halaman undangan menyajikan berkas asli —
 * tampilannya benar, hanya belum hemat.
 */
/*
 * Kuncinya dilepas saat job MULAI dikerjakan, bukan saat selesai.
 * Potongan foto bisa diubah selagi varian sedang dibuat; dengan kunci yang
 * ditahan sampai selesai, permintaan ulang itu dibuang diam-diam dan
 * variannya tetap memakai potongan lama selamanya.
 */
class ProcessInvitationMedia implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 120;

    /** Koleksi yang bukan gambar raster tidak punya varian. */
    private const SKIPPED = [MediaCollection::Music];

    public function __construct(
        public readonly int $mediaId,
        public readonly bool $force = false,
    ) {
        // Dekode gambar: berat memori, sengaja satu per satu. Lihat App\Enums\Antrean.
        $this->onQueue(Antrean::Media->value);
    }

    public function uniqueId(): string
    {
        return "media:{$this->mediaId}";
    }

    /** @return array<int, int> */
    public function backoff(): array
    {
        return [10, 60];
    }

    public function handle(ImageProcessor $processor): void
    {
        $media = InvitationMedia::find($this->mediaId);

        if ($media === null) {
            return;
        }

        if (in_array($media->collection, self::SKIPPED, strict: true)) {
            return;
        }

        if ($media->isProcessed() && ! $this->force) {
            return;
        }

        $disk = Storage::disk($media->disk);

        if (! $disk->exists($media->path)) {
            Log::warning('Berkas media tidak ditemukan saat diproses', [
                'media_id' => $media->id,
                'path' => $media->path,
            ]);

            return;
        }

        $directory = trim(dirname($media->path), '.');
        $name = pathinfo($media->path, PATHINFO_FILENAME);
        $written = [];

        try {
            $result = $processor->variants(
                sourceBytes: (string) $disk->get($media->path),
                pathFor: function (string $suffix, string $extension) use ($directory, $name, &$written): string {
                    $path = ($directory !== '' ? "{$directory}/" : '')."{$name}-{$suffix}.{$extension}";
                    $written[] = $path;

                    return $path;
                },
                store: function (string $path, string $bytes) use ($disk): void {
                    $disk->put($path, $bytes);
                },
                crop: $media->crop,
            );
        } catch (Throwable $e) {
            // Varian yang sempat tertulis sebelum gagal tidak boleh jadi
            // sampah tanpa pemilik.
            foreach ($written as $path) {
                $disk->delete($path);
            }

            throw $e;
        }

        $stale = array_diff(array_values($media->variants ?? []), array_values($result['variants']));

        $media->forceFill([
            'variants' => $result['variants'],
            'width' => $result['width'],
            'height' => $result['height'],
            'bytes' => $disk->size($media->path),
            'processed_at' => now(),
        ])->saveQuietly();

        // Pemrosesan ulang dengan daftar lebar yang berubah meninggalkan
        // varian lama; dibuang setelah baris database menunjuk yang baru.
        foreach ($stale as $path) {
            $disk->delete($path);
        }
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Gagal memproses media undangan', [
            'media_id' => $this->mediaId,
            'pesan' => $exception->getMessage(),
        ]);
    }
}
