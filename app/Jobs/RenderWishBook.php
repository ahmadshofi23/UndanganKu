<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\Antrean;
use App\Models\Invitation;
use App\Services\Invitation\WishBook;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Render buku ucapan PDF di luar permintaan.
 *
 * Dompdf naik kuadratik terhadap jumlah ucapan — 2000 ucapan butuh
 * 101 detik pada mesin pengembangan, dan beberapa kali itu pada vCPU
 * bersama. Dikerjakan di dalam permintaan, satu unduhan mengunci satu
 * worker FPM selama menit-menitan dan tetap gagal di batas waktu nginx.
 * Ambangnya ada di WishBook::AMBANG_ANTREAN.
 *
 * Kuncinya dipegang sampai job mulai dikerjakan: dua orang yang menekan
 * tombol unduh bersamaan tidak perlu merender berkas yang sama dua kali,
 * tapi permintaan setelah render berjalan harus tetap bisa masuk —
 * ucapan baru bisa disetujui kapan saja, dan sidik jarinya sudah berbeda.
 */
class RenderWishBook implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    /**
     * Lebih longgar daripada job lain.
     *
     * Buku 2000 ucapan terukur 101 detik di mesin pengembangan; di VPS
     * dengan vCPU bersama anggaplah tiga sampai lima kali lipat. Timeout
     * yang terlalu ketat hanya mengubah kegagalan batas waktu di nginx
     * menjadi kegagalan batas waktu di antrean.
     */
    public int $timeout = 900;

    public function __construct(
        public readonly int $invitationId,
        public readonly string $fingerprint,
    ) {
        // Render dompdf bisa semenit lebih untuk buku besar. Lihat App\Enums\Antrean.
        $this->onQueue(Antrean::Berkas->value);
    }

    /** Satu isi buku, satu job — bukan satu undangan, satu job. */
    public function uniqueId(): string
    {
        return "wish-book:{$this->invitationId}:{$this->fingerprint}";
    }

    /** @return array<int, int> */
    public function backoff(): array
    {
        return [30, 120];
    }

    public function handle(WishBook $book): void
    {
        $invitation = Invitation::find($this->invitationId);

        if ($invitation === null) {
            return;
        }

        /*
         * store() menghitung sidik jarinya sendiri, jadi yang dirender
         * selalu isi terbaru — bukan isi saat job dibuat. Kalau ada
         * ucapan yang disetujui di sela-sela itu, berkas yang dihasilkan
         * memakai nama yang berbeda dari $fingerprint, dan permintaan
         * unduh berikutnya memang sudah mencari nama yang baru itu.
         * $fingerprint di sini hanya pembeda kunci antrean.
         */
        $book->store($invitation);
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Gagal merender buku ucapan', [
            'invitation_id' => $this->invitationId,
            'fingerprint' => $this->fingerprint,
            'pesan' => $exception->getMessage(),
        ]);
    }
}
