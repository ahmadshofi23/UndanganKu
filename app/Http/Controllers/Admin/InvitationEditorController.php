<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\InvitationEvent;
use App\Models\InvitationMedia;
use App\Models\InvitationPerson;
use App\Models\Theme;
use App\Services\Admin\PreReviewChecklist;
use App\Services\Invitation\RenderContextFactory;
use App\Services\Invitation\SkippedSection;
use Inertia\Inertia;
use Inertia\Response;

class InvitationEditorController extends Controller
{
    public function __construct(
        private readonly PreReviewChecklist $checklist,
        private readonly RenderContextFactory $contexts,
    ) {}

    public function __invoke(Invitation $invitation): Response
    {
        $this->authorize('update', $invitation);

        $invitation->load([
            'client', 'eventType', 'order', 'persons', 'events',
            'media', 'themeVersion.theme',
        ]);

        return Inertia::render('Admin/Invitations/Editor', [
            'invitation' => $this->summary($invitation),
            'persons' => $invitation->persons->sortBy('sort_order')->values()
                ->map(fn (InvitationPerson $p) => [
                    'id' => $p->id,
                    'role' => $p->role->value,
                    'full_name' => $p->full_name,
                    'title_prefix' => $p->title_prefix,
                    'title_suffix' => $p->title_suffix,
                    'nickname' => $p->nickname,
                    'father_name' => $p->father_name,
                    'mother_name' => $p->mother_name,
                    'child_order' => $p->child_order,
                    'instagram' => $p->instagram,
                ])->all(),

            'events' => $invitation->events->sortBy('sort_order')->values()
                ->map(fn (InvitationEvent $e) => [
                    'id' => $e->id,
                    'key' => $e->key,
                    'name' => $e->name,
                    'is_primary' => $e->is_primary,
                    'starts_at' => $e->startsAtLocal()->format('Y-m-d\TH:i'),
                    'ends_at' => $e->endsAtLocal()?->format('Y-m-d\TH:i'),
                    'timezone' => $e->timezone,
                    'venue_name' => $e->venue_name,
                    'address' => $e->address,
                    'maps_url' => $e->maps_url,
                    'lat' => $e->lat,
                    'lng' => $e->lng,
                    'note' => $e->note,
                    'has_map' => $e->static_map_path !== null,
                ])->all(),

            'media' => $this->media($invitation),
            'themes' => $this->themes(),
            'checklist' => $this->checklist->for($invitation),
            'skipped' => $this->skipped($invitation),
            'previewUrl' => route('admin.invitations.preview', $invitation),
            'can' => ['publish' => request()->user()?->can('publish', $invitation)],
        ]);
    }

    /** @return array<string, mixed> */
    private function summary(Invitation $invitation): array
    {
        return [
            'id' => $invitation->id,
            'slug' => $invitation->slug,
            'title' => $invitation->title,
            'status' => $invitation->status->value,
            'status_label' => $invitation->status->label(),
            'event_type' => $invitation->eventType->name,
            // Undangan demo milik platform, bukan milik customer mana pun.
            'client' => $invitation->client->name ?? 'Demo platform',
            'theme_version_id' => $invitation->theme_version_id,
            'theme_name' => $invitation->themeVersion->theme->name,
            'settings' => $invitation->settings ?? [],
            'theme_overrides' => $invitation->theme_overrides ?? [],
            'og_image_path' => $invitation->og_image_path,
            'published_at' => $invitation->published_at?->toDateString(),
            'expires_at' => $invitation->expires_at?->toDateString(),
            'public_url' => url('/'.$invitation->slug),
            'order_url' => $invitation->order === null
                ? null
                : route('admin.orders.show', $invitation->order),
            'is_ready' => $this->checklist->isReady($invitation),
        ];
    }

    /** @return array<string, array<int, array<string, mixed>>> */
    private function media(Invitation $invitation): array
    {
        return $invitation->media
            ->sortBy(['collection', 'sort_order'])
            ->groupBy(fn (InvitationMedia $m) => $m->collection->value)
            ->map(fn ($group) => $group->values()->map(fn (InvitationMedia $m) => [
                'id' => $m->id,
                'url' => $m->variantUrl(400),
                'caption' => $m->caption,
                'sort_order' => $m->sort_order,
                'processed' => $m->isProcessed(),
                'bytes' => $m->bytes,
                'collection' => $m->collection->value,
                'crop' => $m->crop,
                // Pemotong perlu berkas aslinya, bukan varian yang sudah
                // dipotong: bingkainya digeser di atas foto utuh.
                'source_url' => $m->url(),
            ])->all())
            ->all();
    }

    /** @return array<int, array<string, mixed>> */
    private function themes(): array
    {
        return Theme::selectable()->with('publishedVersion')->orderBy('sort_order')->get()
            ->filter(fn (Theme $theme) => $theme->publishedVersion !== null)
            ->map(fn (Theme $theme) => [
                'id' => $theme->id,
                'name' => $theme->name,
                'tier' => $theme->tier->value,
                'version_id' => $theme->publishedVersion?->id,
                'event_types' => $theme->event_type_keys ?? [],
            ])
            ->values()
            ->all();
    }

    /**
     * Section yang aktif di tema tapi tidak jadi tampil karena datanya
     * belum ada. Tanpa ini admin mengira temanya rusak (dokumen 09 §4).
     *
     * @return array<int, array{key: string, reason: string, message: string}>
     */
    private function skipped(Invitation $invitation): array
    {
        return collect($this->contexts->make($invitation, null, preview: true)->skipped)
            ->map(fn (SkippedSection $section) => [
                'key' => $section->key,
                'reason' => $section->reason,
                'message' => $section->message(),
            ])
            ->all();
    }
}
