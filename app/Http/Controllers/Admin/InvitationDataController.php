<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\PersonRole;
use App\Http\Controllers\Controller;
use App\Jobs\GenerateOgImage;
use App\Jobs\GenerateStaticMap;
use App\Models\Invitation;
use App\Models\InvitationEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InvitationDataController extends Controller
{
    public function update(Request $request, Invitation $invitation): RedirectResponse
    {
        $this->authorize('update', $invitation);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],

            'persons' => ['required', 'array', 'min:1', 'max:2'],
            'persons.*.id' => ['nullable', 'integer'],
            'persons.*.role' => ['required', Rule::enum(PersonRole::class)],
            'persons.*.full_name' => ['required', 'string', 'max:160'],
            'persons.*.title_prefix' => ['nullable', 'string', 'max:40'],
            'persons.*.title_suffix' => ['nullable', 'string', 'max:60'],
            'persons.*.nickname' => ['required', 'string', 'max:40'],
            'persons.*.father_name' => ['nullable', 'string', 'max:160'],
            'persons.*.mother_name' => ['nullable', 'string', 'max:160'],
            'persons.*.child_order' => ['nullable', 'string', 'max:60'],
            'persons.*.instagram' => ['nullable', 'string', 'max:60'],

            'events' => ['required', 'array', 'min:1', 'max:6'],
            'events.*.id' => ['nullable', 'integer'],
            'events.*.key' => ['required', 'string', 'max:30'],
            'events.*.name' => ['required', 'string', 'max:80'],
            'events.*.is_primary' => ['required', 'boolean'],
            'events.*.starts_at' => ['required', 'date'],
            'events.*.ends_at' => ['nullable', 'date', 'after:events.*.starts_at'],
            'events.*.timezone' => ['required', 'timezone'],
            'events.*.venue_name' => ['required', 'string', 'max:160'],
            'events.*.address' => ['nullable', 'string', 'max:500'],
            'events.*.maps_url' => ['nullable', 'url', 'max:500'],
            'events.*.lat' => ['nullable', 'numeric', 'between:-90,90'],
            'events.*.lng' => ['nullable', 'numeric', 'between:-180,180'],
            'events.*.note' => ['nullable', 'string', 'max:500'],
        ]);

        // Tepat satu acara utama: countdown dan og:description membacanya,
        // dan ada partial unique index yang akan menolak dua-duanya.
        $primary = collect($request->array('events'))->where('is_primary', true)->count();

        if ($primary !== 1) {
            return back()->withErrors(['events' => 'Tandai tepat satu acara sebagai acara utama.']);
        }

        DB::transaction(function () use ($invitation, $validated): void {
            $invitation->forceFill(['title' => $validated['title']])->save();

            $this->syncPersons($invitation, $validated['persons']);
            $this->syncEvents($invitation, $validated['events']);
        });

        /*
         * Nama dan tanggal berubah berarti kartu pratinjau WhatsApp yang
         * sudah tersebar jadi usang. Dibuat ulang setiap simpan, bukan
         * hanya saat terbit.
         */
        GenerateOgImage::dispatch($invitation->id);

        return back()->with('success', 'Perubahan tersimpan');
    }

    /** @param array<int, array<string, mixed>> $persons */
    private function syncPersons(Invitation $invitation, array $persons): void
    {
        $kept = [];

        foreach ($persons as $index => $data) {
            $person = $invitation->persons()->updateOrCreate(
                ['id' => $data['id'] ?? null],
                [
                    'role' => $data['role'],
                    'full_name' => $data['full_name'],
                    'nickname' => $data['nickname'],
                    'father_name' => $data['father_name'] ?? null,
                    'mother_name' => $data['mother_name'] ?? null,
                    'title_prefix' => $data['title_prefix'] ?? null,
                    'title_suffix' => $data['title_suffix'] ?? null,
                    'child_order' => $data['child_order'] ?? null,
                    'instagram' => $data['instagram'] ?? null,
                    'sort_order' => $index,
                ],
            );

            $kept[] = $person->id;
        }

        $invitation->persons()->whereNotIn('id', $kept)->delete();
    }

    /** @param array<int, array<string, mixed>> $events */
    private function syncEvents(Invitation $invitation, array $events): void
    {
        $kept = [];

        foreach ($events as $index => $data) {
            $existing = isset($data['id'])
                ? $invitation->events()->whereKey($data['id'])->first()
                : null;

            $movedPin = $existing !== null
                && ((string) $existing->lat !== (string) ($data['lat'] ?? null)
                    || (string) $existing->lng !== (string) ($data['lng'] ?? null));

            $event = $invitation->events()->updateOrCreate(
                ['id' => $data['id'] ?? null],
                [
                    'key' => $data['key'],
                    'name' => $data['name'],
                    'is_primary' => $data['is_primary'],
                    'starts_at' => $data['starts_at'],
                    'ends_at' => $data['ends_at'] ?? null,
                    'timezone' => $data['timezone'],
                    'venue_name' => $data['venue_name'],
                    'address' => $data['address'] ?? null,
                    'maps_url' => $data['maps_url'] ?? null,
                    'lat' => $data['lat'] ?? null,
                    'lng' => $data['lng'] ?? null,
                    'note' => $data['note'] ?? null,
                    'sort_order' => $index,
                ],
            );

            $kept[] = $event->id;

            // Koordinat pindah berarti peta lamanya menunjuk tempat yang
            // salah — lebih buruk daripada tidak punya peta sama sekali.
            if ($movedPin || $existing === null) {
                $this->refreshMap($event, replace: $movedPin);
            }
        }

        $invitation->events()->whereNotIn('id', $kept)->delete();
    }

    private function refreshMap(InvitationEvent $event, bool $replace): void
    {
        if ($event->lat === null || $event->lng === null) {
            return;
        }

        GenerateStaticMap::dispatch($event->id, $replace);
    }
}
