<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Jobs\GenerateOgImage;
use App\Jobs\ProcessInvitationMedia;
use App\Models\Invitation;
use App\Models\InvitationMedia;
use Illuminate\Console\Command;

/**
 * Menjalankan pipeline gambar dari baris perintah.
 *
 * Dipakai untuk mengejar media lama yang belum punya varian, dan untuk
 * membuat ulang semuanya setelah daftar lebar di config berubah.
 */
class ProcessMediaCommand extends Command
{
    protected $signature = 'media:process
        {--invitation= : Batasi ke satu undangan (id atau slug)}
        {--force : Proses ulang media yang sudah punya varian}
        {--og : Buat ulang gambar OG juga}
        {--sync : Kerjakan sekarang, jangan lewat antrean}';

    protected $description = 'Membuat varian gambar WebP dan gambar OG undangan';

    public function handle(): int
    {
        $invitation = $this->resolveInvitation();

        if ($invitation === false) {
            return self::FAILURE;
        }

        $media = InvitationMedia::query()
            ->when($invitation, fn ($query) => $query->where('invitation_id', $invitation->id))
            ->when(! $this->option('force'), fn ($query) => $query->unprocessed())
            ->orderBy('id')
            ->get();

        if ($media->isEmpty()) {
            $this->info('Tidak ada media yang perlu diproses.');
        } else {
            $bar = $this->output->createProgressBar($media->count());
            $bar->start();

            foreach ($media as $item) {
                $this->dispatch(new ProcessInvitationMedia($item->id, (bool) $this->option('force')));
                $bar->advance();
            }

            $bar->finish();
            $this->newLine(2);
            $this->info("{$media->count()} media diproses.");
        }

        if ($this->option('og')) {
            $this->generateOgImages($invitation);
        }

        return self::SUCCESS;
    }

    private function generateOgImages(?Invitation $invitation): void
    {
        $invitations = Invitation::query()
            ->when($invitation, fn ($query) => $query->whereKey($invitation->id))
            ->pluck('id');

        foreach ($invitations as $id) {
            $this->dispatch(new GenerateOgImage($id));
        }

        $this->info("{$invitations->count()} gambar OG dibuat.");
    }

    private function dispatch(object $job): void
    {
        if ($this->option('sync')) {
            dispatch_sync($job);

            return;
        }

        dispatch($job);
    }

    /** @return Invitation|null|false false berarti argumen salah */
    private function resolveInvitation(): Invitation|null|false
    {
        $value = $this->option('invitation');

        if ($value === null) {
            return null;
        }

        $invitation = is_numeric($value)
            ? Invitation::find((int) $value)
            : Invitation::bySlug((string) $value)->first();

        if ($invitation === null) {
            $this->error("Undangan '{$value}' tidak ditemukan.");

            return false;
        }

        return $invitation;
    }
}
