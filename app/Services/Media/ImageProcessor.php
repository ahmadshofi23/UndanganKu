<?php

declare(strict_types=1);

namespace App\Services\Media;

use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Drivers\Imagick\Driver as ImagickDriver;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;
use Intervention\Image\Interfaces\ImageManagerInterface;

/**
 * Mengubah satu berkas gambar jadi beberapa varian lebar dalam format WebP.
 *
 * Berkas asli tidak pernah diubah atau dihapus: varian bisa dibuat ulang
 * kapan saja, dan kalau nanti daftar lebar di config berubah, sumbernya
 * masih utuh.
 */
class ImageProcessor
{
    public function __construct(
        private readonly ImageManagerInterface $manager,
    ) {}

    public static function make(): self
    {
        $driver = config('undanganku.image_driver') === 'imagick' && extension_loaded('imagick')
            ? new ImagickDriver
            : new GdDriver;

        return new self(ImageManager::usingDriver($driver));
    }

    /**
     * @param  callable(string $suffix, string $extension): string  $pathFor
     *                                                                        Membuat path tujuan untuk satu varian; pemanggil yang menentukan
     *                                                                        letaknya, service ini tidak tahu soal disk.
     * @param  callable(string $path, string $bytes): void  $store
     * @param  array{x: float, y: float, w: float, h: float}|null  $crop  Potongan ternormalkan 0–1.
     * @return array{variants: array<int, string>, width: int, height: int}
     */
    public function variants(
        string $sourceBytes,
        callable $pathFor,
        callable $store,
        ?array $crop = null,
    ): array {
        $image = $this->decode($sourceBytes);

        if ($crop !== null) {
            $image = $this->crop($image, $crop);
        }

        /*
         * Diukur setelah dipotong, bukan sebelum: inilah ukuran yang
         * diwakili varian-varian di bawah, dan yang dipakai halaman
         * undangan untuk menyisakan ruang sebelum gambarnya termuat.
         */
        $originalWidth = $image->width();
        $originalHeight = $image->height();

        /** @var array<int, int> $widths */
        $widths = config('undanganku.image_variants', [400, 800, 1200]);
        rsort($widths);

        $quality = (int) config('undanganku.image_quality', 82);
        $variants = [];

        /*
         * Diturunkan bertahap dari besar ke kecil: setiap varian dibuat dari
         * hasil langkah sebelumnya, bukan dari sumber penuh. Satu gambar
         * 6000px hanya didekode sekali, dan penskalaan bertingkat juga lebih
         * halus hasilnya.
         */
        foreach ($widths as $width) {
            // scaleDown tidak pernah memperbesar: foto 600px tidak akan
            // dipalsukan menjadi varian 1200px.
            if ($originalWidth < $width) {
                continue;
            }

            $image->scaleDown(width: $width);

            $path = $pathFor((string) $width, 'webp');
            $store($path, (string) $image->encode(new WebpEncoder(quality: $quality)));

            $variants[$width] = $path;
        }

        // Sumber lebih kecil dari varian terkecil: pakai apa adanya, supaya
        // srcset tidak pernah kosong.
        if ($variants === []) {
            $path = $pathFor((string) $originalWidth, 'webp');
            $store($path, (string) $image->encode(new WebpEncoder(quality: $quality)));

            $variants[$originalWidth] = $path;
        }

        ksort($variants, SORT_NUMERIC);

        return [
            'variants' => $variants,
            'width' => $originalWidth,
            'height' => $originalHeight,
        ];
    }

    /**
     * Terapkan potongan ternormalkan (0–1) pada gambar yang sudah diluruskan.
     *
     * Dijepit ke dalam bingkai gambar: koordinat datang dari peramban, dan
     * yang datang dari peramban tidak pernah dipercaya apa adanya. Potongan
     * yang menyusut jadi nol dikembalikan sebagai gambar utuh, bukan
     * dilempar sebagai galat — foto yang tampil tanpa dipotong jauh lebih
     * baik daripada undangan tanpa foto.
     *
     * @param  array{x: float, y: float, w: float, h: float}  $crop
     */
    private function crop(ImageInterface $image, array $crop): ImageInterface
    {
        $lebarAsli = $image->width();
        $tinggiAsli = $image->height();

        $x = (int) round(max(0.0, min(1.0, $crop['x'])) * $lebarAsli);
        $y = (int) round(max(0.0, min(1.0, $crop['y'])) * $tinggiAsli);
        $lebar = (int) round(max(0.0, min(1.0, $crop['w'])) * $lebarAsli);
        $tinggi = (int) round(max(0.0, min(1.0, $crop['h'])) * $tinggiAsli);

        $lebar = min($lebar, $lebarAsli - $x);
        $tinggi = min($tinggi, $tinggiAsli - $y);

        if ($lebar < 1 || $tinggi < 1) {
            return $image;
        }

        return $image->crop($lebar, $tinggi, $x, $y);
    }

    public function decode(string $bytes): ImageInterface
    {
        // orient() menerapkan rotasi EXIF. Tanpa ini foto dari ponsel yang
        // dipotret tegak akan tampil miring, karena WebP tidak membawa EXIF.
        return $this->manager->decodeBinary($bytes)->orient();
    }

    public function manager(): ImageManagerInterface
    {
        return $this->manager;
    }
}
