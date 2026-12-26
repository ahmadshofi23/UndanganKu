<?php

declare(strict_types=1);

namespace App\Services\Invitation;

/**
 * Mengurai URL video jadi bagian yang aman dipakai di markup.
 *
 * Penguraian ditaruh di sini, bukan di Blade, karena hasilnya menentukan URL
 * yang disematkan: salah urai berarti iframe menunjuk ke alamat yang tidak
 * kita kehendaki. Hanya YouTube dan Vimeo yang dikenali; URL lain tidak
 * disematkan sama sekali.
 */
class VideoEmbed
{
    /** @return array{provider: string, id: string, embed: string, thumbnail: string|null}|null */
    public function parse(?string $url): ?array
    {
        if (! is_string($url) || trim($url) === '') {
            return null;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        if (str_contains($host, 'youtube.com') || str_contains($host, 'youtu.be')) {
            $id = $this->youtubeId($url, $host);

            return $id === null ? null : [
                'provider' => 'youtube',
                'id' => $id,
                // nocookie: tidak menanam cookie pelacak sebelum tamu menekan
                // tombol putar (dokumen 12).
                'embed' => "https://www.youtube-nocookie.com/embed/{$id}?rel=0",
                'thumbnail' => "https://i.ytimg.com/vi/{$id}/hqdefault.jpg",
            ];
        }

        if (str_contains($host, 'vimeo.com')) {
            $id = $this->vimeoId($url);

            return $id === null ? null : [
                'provider' => 'vimeo',
                'id' => $id,
                'embed' => "https://player.vimeo.com/video/{$id}?dnt=1",
                'thumbnail' => null,
            ];
        }

        return null;
    }

    private function youtubeId(string $url, string $host): ?string
    {
        $id = str_contains($host, 'youtu.be')
            ? trim((string) parse_url($url, PHP_URL_PATH), '/')
            : null;

        if ($id === null) {
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
            $id = is_string($query['v'] ?? null) ? $query['v'] : null;

            // Format /embed/ID dan /shorts/ID.
            if ($id === null && preg_match('~/(?:embed|shorts)/([^/?#]+)~', $url, $m) === 1) {
                $id = $m[1];
            }
        }

        return $this->clean($id, '/^[A-Za-z0-9_-]{6,20}$/');
    }

    private function vimeoId(string $url): ?string
    {
        preg_match('~vimeo\.com/(?:video/)?(\d+)~', $url, $m);

        return $this->clean($m[1] ?? null, '/^\d{6,12}$/');
    }

    /** Hanya id yang bentuknya memang id; sisanya ditolak, bukan dibersihkan. */
    private function clean(?string $id, string $pattern): ?string
    {
        return is_string($id) && preg_match($pattern, $id) === 1 ? $id : null;
    }
}
