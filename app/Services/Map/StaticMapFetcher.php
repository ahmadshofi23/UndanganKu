<?php

declare(strict_types=1);

namespace App\Services\Map;

use App\Models\InvitationEvent;
use App\Services\Media\ImageProcessor;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Intervention\Image\Encoders\WebpEncoder;

/**
 * Mengambil gambar peta lokasi dari Google Static Maps.
 *
 * Gambarnya diunduh di server lalu disimpan sendiri. Menautkan URL Static
 * Maps langsung dari HTML akan menaruh kunci API di kode sumber halaman yang
 * dibuka setiap tamu, dan menagih satu permintaan tiap kunjungan.
 */
class StaticMapFetcher
{
    private const ENDPOINT = 'https://maps.googleapis.com/maps/api/staticmap';

    public function __construct(
        private readonly ImageProcessor $processor,
    ) {}

    public function configured(): bool
    {
        return filled(config('undanganku.maps.key'));
    }

    /**
     * @return string|null Isi berkas WebP, atau null bila peta tidak bisa dibuat
     */
    public function fetch(InvitationEvent $event): ?string
    {
        if (! $this->configured() || $event->lat === null || $event->lng === null) {
            return null;
        }

        [$width, $height] = config('undanganku.maps.size', [640, 320]);
        $coordinate = "{$event->lat},{$event->lng}";

        $response = Http::timeout(15)->retry(2, 500, throw: false)->get(self::ENDPOINT, [
            'center' => $coordinate,
            'zoom' => config('undanganku.maps.zoom', 16),
            'size' => "{$width}x{$height}",
            'scale' => config('undanganku.maps.scale', 2),
            'maptype' => 'roadmap',
            'markers' => 'color:'.config('undanganku.maps.marker_color', '0x8A9A5B')."|{$coordinate}",
            'key' => config('undanganku.maps.key'),
        ]);

        if ($response->failed()) {
            /*
             * Pesan galat Google dicatat, tapi URL-nya tidak: query string-nya
             * memuat kunci API dan log bisa terkirim ke layanan pihak ketiga.
             */
            Log::warning('Gagal mengambil peta statis', [
                'event_id' => $event->id,
                'status' => $response->status(),
                'pesan' => mb_substr($response->body(), 0, 200),
            ]);

            return null;
        }

        /*
         * Google mengembalikan PNG. Diubah ke WebP karena peta jalan penuh
         * bidang warna datar — WebP memangkasnya jauh lebih dalam.
         */
        return (string) $this->processor
            ->decode($response->body())
            ->encode(new WebpEncoder(quality: (int) config('undanganku.maps.quality', 80)));
    }
}
