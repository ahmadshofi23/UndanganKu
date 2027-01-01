<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\Antrean;
use App\Models\InvitationEvent;
use App\Services\Map\StaticMapFetcher;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Menyimpan gambar peta satu acara ke `static_map_path`.
 *
 * Perlu dijalankan ulang bila koordinat acaranya berubah. Tanpa kunci API
 * job ini tidak melakukan apa-apa, dan section acara jatuh ke tombol
 * "Buka di Google Maps" yang tidak bergantung pada gambar.
 */
class GenerateStaticMap implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    public function __construct(
        public readonly int $eventId,
        public readonly bool $force = false,
    ) {
        // Mengambil lalu memproses ulang gambar peta. Lihat App\Enums\Antrean.
        $this->onQueue(Antrean::Media->value);
    }

    public function uniqueId(): string
    {
        return "map:{$this->eventId}";
    }

    /** @return array<int, int> */
    public function backoff(): array
    {
        return [30, 120];
    }

    public function handle(StaticMapFetcher $fetcher): void
    {
        $event = InvitationEvent::find($this->eventId);

        if ($event === null) {
            return;
        }

        // Gambar yang diunggah admin sendiri tidak boleh ditimpa diam-diam.
        if ($event->static_map_path !== null && ! $this->force) {
            return;
        }

        $bytes = $fetcher->fetch($event);

        if ($bytes === null) {
            return;
        }

        $disk = Storage::disk(config('undanganku.media_disk'));
        $path = "undangan/{$event->invitation_id}/peta-{$event->id}.webp";
        $previous = $event->static_map_path;

        $disk->put($path, $bytes);

        $event->forceFill(['static_map_path' => $path])->saveQuietly();

        if ($previous !== null && $previous !== $path) {
            $disk->delete($previous);
        }
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Gagal membuat peta statis', [
            'event_id' => $this->eventId,
            'pesan' => $exception->getMessage(),
        ]);
    }
}
