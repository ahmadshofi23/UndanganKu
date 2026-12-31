<?php

declare(strict_types=1);

namespace App\Services\Invitation;

use App\Models\Invitation;
use App\Models\Rsvp;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as PdfDocument;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Buku ucapan sebagai PDF.
 *
 * Hanya ucapan yang sudah disetujui yang ikut. Itu bukan sekadar
 * cerminan apa yang tampil di halaman undangan: ucapan yang belum
 * dimoderasi bisa berisi apa saja, dan berkas ini dibuat untuk disimpan
 * dan dicetak — sesuatu yang tidak bisa ditarik kembali setelah terkirim.
 */
class WishBook
{
    /**
     * Di atas jumlah ini, render pindah ke antrean.
     *
     * Waktu render dompdf naik lebih cepat daripada jumlah ucapannya.
     * Diukur pada mesin pengembangan, yang beberapa kali lebih cepat
     * daripada vCPU bersama di VPS:
     *
     *     50 ucapan →   0,45 detik
     *    200 ucapan →   1,95 detik
     *    500 ucapan →   7,93 detik
     *   1000 ucapan →  27,80 detik
     *   2000 ucapan → 101,70 detik
     *
     * Dari 1000 ke 2000 waktunya hampir empat kali lipat untuk dua kali
     * data, jadi kurvanya kuadratik. Di bawah 150 ucapan render sinkron
     * selesai di bawah satu detik di sini dan beberapa detik di VPS —
     * menunggu antrean untuk itu hanya menambah langkah. Di atasnya,
     * satu permintaan bisa mengunci worker FPM selama menit-menitan dan
     * menabrak batas waktu nginx jauh sebelum berkasnya jadi.
     */
    public const AMBANG_ANTREAN = 150;

    /**
     * Disk private, bukan `media_disk`.
     *
     * Isinya nama dan ucapan para tamu. `media_disk` default-nya `public`
     * dan disajikan langsung oleh web server, jadi berkas di sana bisa
     * diunduh siapa pun yang menebak namanya. Buku ucapan selalu lewat
     * controller yang memeriksa hak akses.
     */
    public const DISK = 'local';

    /** @var array<int, string> Sidik jari per undangan, lihat fingerprint(). */
    private array $fingerprints = [];

    /**
     * Urutan terbit; yang lama lebih dulu.
     *
     * @return list<array{name: string, message: string, at: string, attendance: string|null}>
     */
    public function wishes(Invitation $invitation): array
    {
        $rsvps = Rsvp::where('invitation_id', $invitation->id)
            ->approved()
            ->withMessage()
            /*
             * Kronologis, bukan publicOrder(). Di halaman undangan yang
             * terbaru di atas supaya tamu melihat yang segar; sebuah buku
             * dibaca dari awal, dan ucapan yang dipaku ke atas kehilangan
             * artinya begitu lepas dari halamannya.
             */
            ->oldest('id')
            ->get();

        $ucapan = [];

        foreach ($rsvps as $rsvp) {
            $ucapan[] = [
                'name' => $this->readable($rsvp->name),
                'message' => $this->readable((string) $rsvp->message),
                'at' => $rsvp->created_at?->timezone(
                    (string) config('undanganku.display_timezone')
                )->translatedFormat('j F Y') ?? '',
                'attendance' => $rsvp->attendance?->label(),
            ];
        }

        return $ucapan;
    }

    /**
     * Buang apa yang tidak bisa digambar fontnya.
     *
     * Dompdf hanya membawa DejaVu, dan DejaVu tidak punya emoji. Titik
     * kode di luar BMP tidak keluar sebagai kotak kosong yang sopan —
     * pasangan surrogate-nya tergambar sebagai dua glif sampah. Di buku
     * yang dicetak dan disimpan, hilang lebih baik daripada jadi
     * coretan di tengah kalimat.
     */
    private function readable(string $text): string
    {
        $bersih = preg_replace(
            '/[\x{1F000}-\x{1FAFF}\x{1F000}-\x{10FFFF}\x{FE0F}\x{200D}]/u',
            '',
            $text,
        ) ?? $text;

        // Rapatkan spasi yang ditinggalkan emoji yang dibuang.
        return trim(preg_replace('/ {2,}/', ' ', $bersih) ?? $bersih);
    }

    public function render(Invitation $invitation): PdfDocument
    {
        return Pdf::loadView('pdf.wish-book', [
            'title' => $this->title($invitation),
            'date' => $invitation->events()->oldest('starts_at')->first()
                ?->starts_at?->timezone((string) config('undanganku.display_timezone'))
                ->translatedFormat('l, j F Y'),
            'wishes' => $this->wishes($invitation),
        ])->setPaper('a5');
    }

    public function filename(Invitation $invitation): string
    {
        return 'buku-ucapan-'.$invitation->slug.'-'.now()->format('Ymd').'.pdf';
    }

    /** Jumlah ucapan yang akan masuk buku. */
    public function jumlah(Invitation $invitation): int
    {
        return Rsvp::where('invitation_id', $invitation->id)
            ->approved()->withMessage()->count();
    }

    /** Terlalu besar untuk dirender di dalam satu permintaan. */
    public function perluAntrean(Invitation $invitation): bool
    {
        return $this->jumlah($invitation) >= $this->ambang();
    }

    /**
     * AMBANG_ANTREAN adalah bawaannya, config yang memutuskan.
     *
     * Yang menentukan ambang ini bukan kodenya melainkan mesinnya: render
     * yang selesai dua detik di VPS dua inti butuh beberapa kali lebih
     * lama di satu inti bersama. Deployment yang berbeda perlu angka yang
     * berbeda tanpa menyentuh kode.
     */
    public function ambang(): int
    {
        $dikonfigurasi = (int) config('undanganku.wish_book_queue_threshold');

        /*
         * Nol dianggap tidak diisi, bukan "antrekan semuanya".
         * WISH_BOOK_QUEUE_THRESHOLD= yang kosong di .env terbaca sebagai
         * string kosong, dan (int) '' adalah 0 — tanpa penjagaan ini,
         * satu baris .env yang salah ketik membuat buku satu ucapan pun
         * dikirim ke antrean, dan customer menunggu worker untuk berkas
         * yang sebenarnya jadi dalam setengah detik.
         */
        return $dikonfigurasi > 0 ? $dikonfigurasi : self::AMBANG_ANTREAN;
    }

    public function disk(): FilesystemAdapter
    {
        return Storage::disk(self::DISK);
    }

    /**
     * Sidik jari isi buku.
     *
     * Nama berkas diturunkan dari isinya, bukan dari waktu pembuatannya.
     * Dengan begitu tidak ada yang perlu menandai berkas lama sebagai
     * basi: ucapan baru yang disetujui mengubah sidik jarinya, dan path
     * yang dicari controller otomatis berpindah ke berkas yang belum ada
     * — lalu dibuat. Tidak ada kolom status, tidak ada tabel baru, dan
     * tidak ada keadaan yang bisa salah sinkron dengan berkasnya.
     *
     * updated_at ikut dihitung, bukan hanya id terbesar: ucapan yang
     * dimoderasi ulang atau disunting tidak menambah baris baru.
     */
    public function fingerprint(Invitation $invitation): string
    {
        /*
         * Diingat selama instance ini hidup — satu permintaan, atau satu
         * job. Bukan demi menghemat kueri agregat yang murah, tapi demi
         * ketetapan: satu permintaan unduh memanggilnya beberapa kali
         * (siap(), lalu path() saat mengirim), dan kalau ada ucapan yang
         * disetujui tepat di sela itu, pemanggilan kedua akan menunjuk
         * berkas yang belum ada. Yang baru terkirim pada klik berikutnya.
         */
        return $this->fingerprints[$invitation->id] ??= $this->hitungFingerprint($invitation);
    }

    private function hitungFingerprint(Invitation $invitation): string
    {
        /*
         * toBase(): agregat ini bukan baris Rsvp, dan menyarungkannya ke
         * dalam model hanya membuat ketiga kolomnya tampak seperti
         * properti yang tidak pernah ada.
         */
        $agregat = Rsvp::where('invitation_id', $invitation->id)
            ->approved()->withMessage()
            ->toBase()
            ->selectRaw('count(*) as jumlah, max(id) as terakhir, max(updated_at) as diubah')
            ->first();

        return substr(hash('sha256', implode('|', [
            $invitation->id,
            // Judul dan tanggal tergambar di sampul, jadi perubahannya
            // juga harus menghasilkan berkas baru.
            $invitation->updated_at?->getTimestamp() ?? 0,
            (int) ($agregat->jumlah ?? 0),
            (int) ($agregat->terakhir ?? 0),
            (string) ($agregat->diubah ?? ''),
        ])), 0, 16);
    }

    public function path(Invitation $invitation): string
    {
        return "buku-ucapan/{$invitation->id}/{$this->fingerprint($invitation)}.pdf";
    }

    public function siap(Invitation $invitation): bool
    {
        return $this->disk()->exists($this->path($invitation));
    }

    /**
     * Render lalu simpan, dan kembalikan path-nya.
     *
     * Dipanggil job maupun jalur sinkron: keduanya menyimpan, supaya
     * unduhan kedua atas isi yang sama tidak pernah merender ulang.
     */
    public function store(Invitation $invitation): string
    {
        $path = $this->path($invitation);
        $disk = $this->disk();

        if ($disk->exists($path)) {
            return $path;
        }

        $disk->put($path, $this->render($invitation)->output());

        /*
         * Berkas dari sidik jari lama tidak akan pernah diminta lagi.
         * Dibuang setelah yang baru tertulis, bukan sebelum: kalau render
         * gagal di tengah jalan, yang lama masih bisa diunduh.
         */
        foreach ($disk->files(dirname($path)) as $lama) {
            if ($lama !== $path) {
                $disk->delete($lama);
            }
        }

        return $path;
    }

    private function title(Invitation $invitation): string
    {
        $judul = trim($invitation->title);

        return $judul !== '' ? $judul : Str::headline($invitation->slug);
    }
}
