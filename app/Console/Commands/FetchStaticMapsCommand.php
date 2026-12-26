<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Jobs\GenerateStaticMap;
use App\Models\Invitation;
use App\Models\InvitationEvent;
use App\Services\Map\StaticMapFetcher;
use Illuminate\Console\Command;

class FetchStaticMapsCommand extends Command
{
    protected $signature = 'maps:fetch
        {--invitation= : Batasi ke satu undangan (id atau slug)}
        {--force : Timpa peta yang sudah ada, termasuk unggahan admin}
        {--sync : Kerjakan sekarang, jangan lewat antrean}';

    protected $description = 'Mengambil gambar peta statis untuk acara undangan';

    public function handle(StaticMapFetcher $fetcher): int
    {
        if (! $fetcher->configured()) {
            $this->warn('STATIC_MAPS_KEY belum diisi — peta tidak dibuat.');
            $this->line('Section acara tetap menampilkan tombol "Buka di Google Maps".');

            return self::SUCCESS;
        }

        $slug = $this->option('invitation');
        $invitation = null;

        if ($slug !== null) {
            $invitation = is_numeric($slug)
                ? Invitation::find((int) $slug)
                : Invitation::bySlug((string) $slug)->first();

            if ($invitation === null) {
                $this->error("Undangan '{$slug}' tidak ditemukan.");

                return self::FAILURE;
            }
        }

        $events = InvitationEvent::query()
            ->when($invitation, fn ($query) => $query->where('invitation_id', $invitation->id))
            ->whereNotNull('lat')
            ->whereNotNull('lng')
            ->when(! $this->option('force'), fn ($query) => $query->whereNull('static_map_path'))
            ->orderBy('id')
            ->get();

        if ($events->isEmpty()) {
            $this->info('Tidak ada acara yang perlu peta.');

            return self::SUCCESS;
        }

        foreach ($events as $event) {
            $job = new GenerateStaticMap($event->id, (bool) $this->option('force'));

            $this->option('sync') ? dispatch_sync($job) : dispatch($job);
        }

        $this->info("{$events->count()} peta diproses.");

        return self::SUCCESS;
    }
}
