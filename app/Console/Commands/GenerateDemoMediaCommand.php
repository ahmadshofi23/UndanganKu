<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\MediaCollection;
use App\Models\InvitationEvent;
use App\Models\InvitationMedia;
use App\Models\Theme;
use Illuminate\Console\Command;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;

/**
 * Membuat gambar placeholder untuk undangan demo.
 *
 * Undangan demo harus bisa dibuka kapan saja — termasuk di mesin baru yang
 * belum punya berkas media apa pun — sehingga setiap baris invitation_media
 * milik undangan demo selalu menunjuk ke berkas yang benar-benar ada.
 * Foto asli tema nantinya menimpa berkas ini.
 */
class GenerateDemoMediaCommand extends Command
{
    protected $signature = 'demo:media
        {--force : Timpa berkas yang sudah ada}
        {--skip-process : Jangan jalankan pipeline gambar setelahnya}';

    protected $description = 'Membuat gambar placeholder untuk media undangan demo';

    /** Palet per tema, agar tiap demo terlihat berbeda. */
    private const PALETTES = [
        'sage-arch' => [[0x8A, 0x9A, 0x5B], [0xE8, 0xE2, 0xD4], [0xC9, 0xA2, 0x27]],
        'ivory-minimal' => [[0xD9, 0xCE, 0xC0], [0xF7, 0xF4, 0xEF], [0xA8, 0x96, 0x7F]],
        'gold-luxe' => [[0x2B, 0x2B, 0x2B], [0xC9, 0xA2, 0x27], [0xF2, 0xE7, 0xD0]],
    ];

    public function handle(): int
    {
        if (! extension_loaded('gd')) {
            $this->error('Ekstensi GD dibutuhkan.');

            return self::FAILURE;
        }

        $media = InvitationMedia::query()
            ->whereHas('invitation', fn ($query) => $query->where('is_demo', true))
            ->with('invitation')
            ->get();

        if ($media->isEmpty()) {
            $this->warn('Tidak ada media undangan demo. Jalankan db:seed dulu.');

            return self::SUCCESS;
        }

        $disk = Storage::disk(config('undanganku.media_disk'));
        $made = 0;
        $skipped = 0;

        foreach ($media as $item) {
            // Musik bukan gambar; berkas audio demo disiapkan terpisah.
            if ($item->collection === MediaCollection::Music) {
                $skipped++;

                continue;
            }

            if ($disk->exists($item->path) && ! $this->option('force')) {
                $skipped++;

                continue;
            }

            [$width, $height] = match ($item->collection) {
                MediaCollection::Qris => [600, 600],
                MediaCollection::Og => [1200, 630],
                MediaCollection::Ornament => [400, 400],
                default => [1200, 1500],
            };

            $disk->put($item->path, $this->render(
                $width,
                $height,
                self::PALETTES[$item->invitation->slug] ?? self::PALETTES['sage-arch'],
                $item->path,
            ));

            $item->forceFill([
                'width' => $width,
                'height' => $height,
                'bytes' => $disk->size($item->path),
            ])->saveQuietly();

            $made++;
        }

        $this->info("{$made} gambar dibuat, {$skipped} dilewati.");

        $this->renderDemoMaps($disk);

        if ($this->option('skip-process')) {
            return self::SUCCESS;
        }

        /*
         * Berkasnya baru ada sekarang, jadi varian WebP dan gambar OG dibuat
         * di sini — bukan lewat observer pada InvitationMedia. Seeder menulis
         * baris database sebelum berkasnya ada, sehingga observer akan
         * menjalankan job untuk berkas yang belum sempat ditulis.
         */
        $this->newLine();
        $this->call('media:process', [
            '--force' => true,
            '--og' => true,
            '--sync' => true,
        ]);

        $this->linkThemeThumbnails();

        return self::SUCCESS;
    }

    /**
     * Menunjuk thumbnail tema ke sampul undangan demonya.
     *
     * Katalog menampilkan tiap tema di dalam bingkai HP; tanpa gambar,
     * bingkainya kosong dan katalog jadi tidak berguna. Sampul demo adalah
     * wakil paling jujur dari tampilan tema itu. Dijalankan setelah
     * media:process supaya varian WebP-nya sudah ada.
     */
    private function linkThemeThumbnails(): void
    {
        $linked = 0;

        foreach (Theme::whereNotNull('demo_slug')->get() as $theme) {
            $cover = InvitationMedia::query()
                ->where('collection', MediaCollection::Cover)
                ->whereHas('invitation', fn ($query) => $query->where('slug', $theme->demo_slug))
                ->first();

            if ($cover === null) {
                continue;
            }

            // Varian 400 cukup: bingkai HP di katalog lebarnya 250 px.
            $path = $cover->variants[400] ?? $cover->path;

            if ($theme->thumbnail_path === $path && ! $this->option('force')) {
                continue;
            }

            $theme->forceFill(['thumbnail_path' => $path])->saveQuietly();
            $linked++;
        }

        if ($linked > 0) {
            $this->info("{$linked} thumbnail tema disambungkan.");
        }
    }

    /**
     * Peta contoh untuk undangan demo.
     *
     * Tanpa STATIC_MAPS_KEY tidak ada peta sungguhan yang bisa diambil,
     * sementara section acara perlu terlihat utuh saat tema didemokan.
     * Gambarnya diberi label jelas supaya tidak disangka peta asli.
     */
    private function renderDemoMaps(Filesystem $disk): void
    {
        // Bila kuncinya ada, peta sungguhan lebih baik: pakai `maps:fetch`.
        if (filled(config('undanganku.maps.key'))) {
            $this->line('STATIC_MAPS_KEY terisi — lewati peta contoh, jalankan `maps:fetch`.');

            return;
        }

        $events = InvitationEvent::query()
            ->whereHas('invitation', fn ($query) => $query->where('is_demo', true))
            ->with('invitation')
            ->when(! $this->option('force'), fn ($query) => $query->whereNull('static_map_path'))
            ->get();

        if ($events->isEmpty()) {
            return;
        }

        [$width, $height] = config('undanganku.maps.size', [640, 320]);

        foreach ($events as $event) {
            $path = "undangan/{$event->invitation_id}/peta-{$event->id}.webp";

            $disk->put($path, $this->renderMap(
                $width * 2,
                $height * 2,
                self::PALETTES[$event->invitation->slug] ?? self::PALETTES['sage-arch'],
            ));

            $event->forceFill(['static_map_path' => $path])->saveQuietly();
        }

        $this->info("{$events->count()} peta contoh dibuat.");
    }

    /** @param array<int, array{int, int, int}> $palette */
    private function renderMap(int $width, int $height, array $palette): string
    {
        $image = $this->canvas($width, $height);

        [, , [$ra, $ga, $ba]] = $palette;

        imagefilledrectangle($image, 0, 0, $width, $height, $this->color($image, 0xE9, 0xE6, 0xDF));

        // Jalan: beberapa garis mendatar dan tegak, tidak meniru kota mana pun.
        $road = $this->color($image, 0xFF, 0xFF, 0xFF);
        $line = $this->color($image, 0xD6, 0xD1, 0xC6);

        foreach ([0.22, 0.55, 0.82] as $t) {
            $y = (int) ($height * $t);
            imagefilledrectangle($image, 0, $y - 9, $width, $y + 9, $road);
            imageline($image, 0, $y - 10, $width, $y - 10, $line);
            imageline($image, 0, $y + 10, $width, $y + 10, $line);
        }

        foreach ([0.3, 0.68] as $t) {
            $x = (int) ($width * $t);
            imagefilledrectangle($image, $x - 9, 0, $x + 9, $height, $road);
            imageline($image, $x - 10, 0, $x - 10, $height, $line);
            imageline($image, $x + 10, 0, $x + 10, $height, $line);
        }

        // Penanda lokasi di tengah.
        $marker = $this->color($image, $ra, $ga, $ba);
        $cx = (int) ($width / 2);
        $cy = (int) ($height / 2);
        imagefilledellipse($image, $cx, $cy, 46, 46, $marker);
        imagefilledellipse($image, $cx, $cy, 18, 18, $this->color($image, 0xFF, 0xFF, 0xFF));

        $label = 'PETA CONTOH';
        $font = (string) config('undanganku.og_font_body');

        if (is_file($font)) {
            // imagettfbbox gagal kalau fontnya tidak terbaca FreeType; label
            // yang melenceng ke kiri lebih baik daripada command yang mati.
            $box = imagettfbbox(22, 0, $font, $label);
            $textWidth = $box === false ? 0 : $box[2] - $box[0];

            imagettftext($image, 22, 0, (int) (($width - $textWidth) / 2), $height - 28,
                $this->color($image, 0x8A, 0x84, 0x78), $font, $label);
        }

        ob_start();
        imagewebp($image, null, 80);
        $bytes = (string) ob_get_clean();
        imagedestroy($image);

        return $bytes;
    }

    /** @param array<int, array{int, int, int}> $palette */
    private function render(int $width, int $height, array $palette, string $seedSource): string
    {
        $image = $this->canvas($width, $height);

        [[$r1, $g1, $b1], [$r2, $g2, $b2], [$ra, $ga, $ba]] = $palette;

        for ($y = 0; $y < $height; $y++) {
            $t = $y / max(1, $height - 1);
            $color = $this->color(
                $image,
                (int) round($r1 + ($r2 - $r1) * $t),
                (int) round($g1 + ($g2 - $g1) * $t),
                (int) round($b1 + ($b2 - $b1) * $t),
            );
            imageline($image, 0, $y, $width, $y, $color);
        }

        // Bentuk acak yang stabil per path, supaya tiap foto galeri berbeda
        // tapi hasilnya tetap sama di setiap mesin.
        $seed = crc32($seedSource);
        $accent = $this->color($image, $ra, $ga, $ba, alpha: 78);

        for ($i = 0; $i < 3; $i++) {
            $diameter = (int) ($width * (0.3 + 0.35 * ((($seed >> ($i * 3)) & 15) / 15)));
            imagefilledellipse(
                $image,
                (int) ($width * ((($seed >> ($i * 5)) & 31) / 31)),
                (int) ($height * ((($seed >> ($i * 7 + 3)) & 31) / 31)),
                $diameter,
                $diameter,
                $accent,
            );
        }

        $label = strtoupper(pathinfo($seedSource, PATHINFO_FILENAME));
        imagestring(
            $image,
            5,
            (int) ($width / 2 - strlen($label) * 4.5),
            (int) ($height / 2),
            $label,
            $this->color($image, 255, 255, 255, alpha: 40),
        );

        ob_start();
        imagejpeg($image, null, 82);
        $bytes = (string) ob_get_clean();
        imagedestroy($image);

        return $bytes;
    }

    /**
     * Kanvas dengan ukuran yang sudah dipastikan masuk akal.
     *
     * Lebar atau tinggi nol datang dari config yang salah, dan GD akan
     * menolaknya dengan pesan yang tidak menyebut asal masalahnya.
     */
    private function canvas(int $width, int $height): \GdImage
    {
        if ($width < 1 || $height < 1) {
            throw new InvalidArgumentException("Ukuran gambar demo tidak masuk akal: {$width}x{$height}.");
        }

        return imagecreatetruecolor($width, $height);
    }

    /**
     * Alokasi warna, dengan kegagalan yang berhenti alih-alih diam.
     *
     * imagecolorallocate mengembalikan false saat paletnya penuh; meneruskan
     * false ke fungsi gambar berikutnya menghasilkan berkas yang salah warna
     * tanpa satu pun pesan error.
     */
    private function color(\GdImage $image, int $red, int $green, int $blue, ?int $alpha = null): int
    {
        $color = $alpha === null
            ? imagecolorallocate($image, $this->channel($red), $this->channel($green), $this->channel($blue))
            : imagecolorallocatealpha(
                $image,
                $this->channel($red),
                $this->channel($green),
                $this->channel($blue),
                max(0, min(127, $alpha)),
            );

        if ($color === false) {
            throw new RuntimeException('Gagal mengalokasikan warna untuk gambar demo.');
        }

        return $color;
    }

    /** @return int<0, 255> */
    private function channel(int $value): int
    {
        return max(0, min(255, $value));
    }
}
