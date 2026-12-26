<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Models\Invitation;
use App\Services\Invitation\InvitationDate;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Geometry\Factories\RectangleFactory;
use Intervention\Image\Interfaces\ImageInterface;
use Intervention\Image\Typography\FontFactory;

/**
 * Menggambar kartu pratinjau 1200x630 yang muncul saat tautan undangan
 * dibagikan di WhatsApp.
 *
 * Perayap WhatsApp tidak menjalankan JavaScript dan tidak membaca halaman:
 * yang dilihat penerima hanya gambar ini. Jadi nama dan tanggal harus
 * tergambar di dalamnya, bukan sekadar foto sampul mentah.
 */
class OgImageRenderer
{
    public function __construct(
        private readonly ImageProcessor $processor,
        private readonly InvitationDate $date,
    ) {}

    /** @return string Isi berkas JPEG */
    public function render(Invitation $invitation, ?string $coverBytes): string
    {
        [$width, $height] = config('undanganku.og_image_size', [1200, 630]);

        $image = $coverBytes !== null
            ? $this->processor->decode($coverBytes)->cover($width, $height)
            : $this->solidBackground($invitation, $width, $height);

        $this->dim($image, $width, $height, $coverBytes !== null ? 0.52 : 0.18);
        $this->writeText($invitation, $image, $width, $height);

        return (string) $image->encode(
            new JpegEncoder(quality: (int) config('undanganku.og_image_quality', 86)),
        );
    }

    private function solidBackground(Invitation $invitation, int $width, int $height): ImageInterface
    {
        $color = data_get($invitation->resolvedConfig(), 'tokens.color.primary', '#8A9A5B');

        return $this->processor->manager()->createImage($width, $height)
            ->fill(is_string($color) ? $color : '#8A9A5B');
    }

    /** Lapisan gelap supaya teks putih tetap terbaca di atas foto apa pun. */
    private function dim(ImageInterface $image, int $width, int $height, float $opacity): void
    {
        $image->drawRectangle(function (RectangleFactory $rectangle) use ($width, $height, $opacity) {
            $rectangle->at(0, 0);
            $rectangle->size($width, $height);
            $rectangle->background(sprintf('rgba(14, 12, 10, %.2f)', $opacity));
        });
    }

    private function writeText(Invitation $invitation, ImageInterface $image, int $width, int $height): void
    {
        $display = (string) config('undanganku.og_font_display');
        $body = (string) config('undanganku.og_font_body');

        // Tanpa berkas font, kartu tetap dibuat — hanya fotonya saja.
        // Lebih baik daripada melempar error dan tidak punya og:image.
        if (! is_file($display) || ! is_file($body)) {
            return;
        }

        $centre = (int) ($width / 2);
        $names = $this->names($invitation);
        $tanggal = $invitation->events->firstWhere('is_primary', true)
            ?? $invitation->events->first();

        $image->text(mb_strtoupper($this->kicker($invitation)), $centre, (int) ($height * 0.30),
            function (FontFactory $font) use ($body) {
                $font->filename($body);
                $font->size(26);
                $font->color('#F3EDE3');
                $font->align('center');
            });

        // Nama panjang diperkecil agar tidak terpotong tepi kartu.
        $image->text($names, $centre, (int) ($height * 0.48),
            function (FontFactory $font) use ($display, $names) {
                $font->filename($display);
                $font->size($this->fitSize($names, maxChars: 22, large: 104, small: 62));
                $font->color('#FFFFFF');
                $font->align('center');
                $font->lineHeight(1.1);
            });

        if ($tanggal !== null) {
            $image->text($this->date->long($tanggal->startsAtLocal()), $centre, (int) ($height * 0.68),
                function (FontFactory $font) use ($body) {
                    $font->filename($body);
                    $font->size(30);
                    $font->color('#F3EDE3');
                    $font->align('center');
                });
        }

        $image->text(mb_strtoupper((string) config('app.name')), $centre, (int) ($height * 0.88),
            function (FontFactory $font) use ($body) {
                $font->filename($body);
                $font->size(18);
                $font->color('#C9A227');
                $font->align('center');
            });
    }

    private function names(Invitation $invitation): string
    {
        $names = $invitation->persons->pluck('nickname')->filter();

        return $names->isEmpty() ? $invitation->title : $names->implode(' & ');
    }

    private function kicker(Invitation $invitation): string
    {
        return $invitation->eventType->key === 'wedding'
            ? 'The Wedding Of'
            : $invitation->eventType->name;
    }

    private function fitSize(string $text, int $maxChars, int $large, int $small): int
    {
        $length = mb_strlen($text);

        if ($length <= $maxChars) {
            return $large;
        }

        // Turun bertahap, tidak pernah di bawah $small.
        return max($small, (int) round($large * $maxChars / $length));
    }
}
