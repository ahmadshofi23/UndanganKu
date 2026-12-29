<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Invitation;
use App\Models\InvitationMedia;
use App\Models\InvitationVisit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Retensi data terjadwal (dokumen 12 §10).
 *
 * Dua janji di dokumen itu sebelumnya tidak pernah dijalankan: kunjungan
 * dipangkas setelah 90 hari, dan undangan yang dihapus dipermanenkan
 * setelah 30 hari. Tanpa perintah ini `invitation_visits` tumbuh
 * selamanya — catatan siapa membuka undangan siapa, disimpan tanpa batas
 * waktu, padahal dokumen privasi menjanjikan sebaliknya.
 */
class PruneRetentionCommand extends Command
{
    protected $signature = 'undanganku:pangkas
                            {--dry-run : Tampilkan rencananya tanpa menghapus apa pun}';

    protected $description = 'Memangkas kunjungan lama dan mempermanenkan undangan yang sudah dihapus';

    /** Agar satu penghapusan besar tidak mengunci tabel kunjungan lama-lama. */
    private const CHUNK = 1000;

    public function handle(): int
    {
        $kering = (bool) $this->option('dry-run');

        $this->pangkasKunjungan($kering);
        $this->permanenkanUndangan($kering);

        if ($kering) {
            $this->comment('Dry run: tidak ada yang dihapus.');
        }

        return self::SUCCESS;
    }

    private function pangkasKunjungan(bool $kering): void
    {
        $hari = (int) config('undanganku.retention.visits_days', 90);
        $batas = now()->subDays($hari);

        $query = InvitationVisit::where('created_at', '<', $batas);
        $jumlah = $query->count();

        if ($jumlah === 0) {
            $this->line("Kunjungan: tidak ada yang lebih tua dari {$hari} hari.");

            return;
        }

        if ($kering) {
            $this->line("Kunjungan: {$jumlah} baris akan dihapus (lebih tua dari {$hari} hari).");

            return;
        }

        $terhapus = 0;

        /*
         * Penghitung view_count di undangan sengaja tidak ikut dikurangi.
         * Angka itu adalah total sepanjang masa yang ditampilkan ke
         * customer; mengurangi riwayat tidak berarti kunjungannya tidak
         * pernah terjadi.
         */
        do {
            $batch = InvitationVisit::where('created_at', '<', $batas)
                ->limit(self::CHUNK)
                ->delete();
            $terhapus += $batch;
        } while ($batch > 0);

        $this->info("Kunjungan: {$terhapus} baris dipangkas (lebih tua dari {$hari} hari).");
    }

    private function permanenkanUndangan(bool $kering): void
    {
        $hari = (int) config('undanganku.retention.soft_deleted_days', 30);
        $batas = now()->subDays($hari);

        $undangan = Invitation::onlyTrashed()
            ->where('deleted_at', '<', $batas)
            ->with('media')
            ->get();

        if ($undangan->isEmpty()) {
            $this->line("Undangan terhapus: tidak ada yang melewati {$hari} hari.");

            return;
        }

        if ($kering) {
            $this->line("Undangan terhapus: {$undangan->count()} akan dipermanenkan beserta medianya.");

            return;
        }

        $berkas = 0;

        foreach ($undangan as $satu) {
            foreach ($satu->media as $media) {
                $berkas += $this->hapusBerkas($media);
            }

            // Baris anak ikut terhapus lewat ON DELETE CASCADE; `orders`
            // sengaja SET NULL supaya catatan pesanan tetap ada.
            $satu->forceDelete();
        }

        $this->info("Undangan terhapus: {$undangan->count()} dipermanenkan, {$berkas} berkas dihapus.");
    }

    /** @return int berkas yang benar-benar dihapus */
    private function hapusBerkas(InvitationMedia $media): int
    {
        $disk = Storage::disk($media->disk);
        $jumlah = 0;

        foreach ([$media->path, ...array_values($media->variants ?? [])] as $path) {
            if (! is_string($path) || $path === '') {
                continue;
            }

            /*
             * Satu path bisa dipakai lebih dari satu undangan — data demo
             * memakai berkas bersama di bawah `demo/`. Menghapusnya karena
             * satu undangan dibuang akan membuat undangan lain kehilangan
             * gambarnya, dan itu tidak bisa dibatalkan.
             */
            if ($this->dipakaiLain($media, $path)) {
                continue;
            }

            if ($disk->exists($path) && $disk->delete($path)) {
                $jumlah++;
            }
        }

        return $jumlah;
    }

    private function dipakaiLain(InvitationMedia $media, string $path): bool
    {
        return InvitationMedia::query()
            ->where('id', '!=', $media->id)
            ->where('disk', $media->disk)
            ->where(fn ($q) => $q->where('path', $path)
                ->orWhereJsonContains('variants', $path))
            ->exists();
    }
}
