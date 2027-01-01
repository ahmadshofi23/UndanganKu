<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\Antrean;
use App\Enums\MediaCollection;
use App\Models\Invitation;
use App\Services\Media\OgImageRenderer;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Membuat kartu pratinjau WhatsApp dan menyimpan pathnya ke undangan.
 *
 * Perlu dijalankan ulang setiap kali nama mempelai, tanggal acara utama,
 * atau foto sampul berubah — kalau tidak, pratinjau yang sudah tersebar
 * akan menampilkan data lama.
 */
class GenerateOgImage implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    public function __construct(
        public readonly int $invitationId,
    ) {
        // Menggambar kartu 1200x630 di atas sampul yang didekode penuh. Lihat App\Enums\Antrean.
        $this->onQueue(Antrean::Media->value);
    }

    public function uniqueId(): string
    {
        return "og:{$this->invitationId}";
    }

    public function handle(OgImageRenderer $renderer): void
    {
        $invitation = Invitation::with(['persons', 'events', 'media', 'eventType', 'themeVersion'])
            ->find($this->invitationId);

        if ($invitation === null) {
            return;
        }

        $disk = Storage::disk(config('undanganku.media_disk'));
        $cover = $invitation->media->firstWhere('collection', MediaCollection::Cover);

        $coverBytes = $cover !== null && $disk->exists($cover->path)
            ? (string) $disk->get($cover->path)
            : null;

        /*
         * Nama berkas dibubuhi cap waktu. Facebook dan WhatsApp meng-cache
         * og:image per URL dengan agresif; path yang sama akan menyajikan
         * gambar lama berhari-hari setelah datanya diperbarui.
         */
        $path = "undangan/{$invitation->id}/og-".now()->timestamp.'.jpg';
        $previous = $invitation->og_image_path;

        $disk->put($path, $renderer->render($invitation, $coverBytes));

        $invitation->forceFill(['og_image_path' => $path])->saveQuietly();

        if ($previous !== null && $previous !== $path) {
            $disk->delete($previous);
        }
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Gagal membuat gambar OG', [
            'invitation_id' => $this->invitationId,
            'pesan' => $exception->getMessage(),
        ]);
    }
}
