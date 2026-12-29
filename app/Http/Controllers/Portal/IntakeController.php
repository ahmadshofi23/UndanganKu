<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Enums\IntakeStep;
use App\Enums\MediaCollection;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Jobs\GenerateOgImage;
use App\Models\GuestImport;
use App\Models\Invitation;
use App\Models\InvitationEvent;
use App\Models\InvitationGift;
use App\Models\InvitationLink;
use App\Models\InvitationMedia;
use App\Models\InvitationPerson;
use App\Models\InvitationStory;
use App\Services\Order\TransitionOrderStatus;
use App\Services\Portal\IntakeRules;
use App\Services\Portal\IntakeWizard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class IntakeController extends Controller
{
    /** Jendela peredam sebelum gambar OG dibuat ulang, dalam detik. */
    private const JEDA_OG = 30;

    public function __construct(
        private readonly IntakeWizard $wizard,
        private readonly IntakeRules $rules,
    ) {}

    public function show(Request $request): InertiaResponse
    {
        $invitation = $this->invitation($request);

        return Inertia::render('Portal/Intake', [
            'order' => $this->order($invitation),
            'steps' => collect($this->steps($invitation))->map(fn (IntakeStep $step) => [
                'key' => $step->value,
                'label' => $step->label(),
                'hint' => $step->hint(),
                'optional' => $step->isOptional(),
            ])->all(),
            'data' => $this->data($invitation),
            'import' => $this->impor($invitation),
            'completeness' => $this->wizard->completeness($invitation),
            'blockers' => $this->wizard->blockers($invitation),
            'locked' => $this->isLocked($invitation),
            'urls' => [
                'save' => route('intake.save', ['token' => $request->route('token')]),
                'media' => route('intake.media.store', ['token' => $request->route('token')]),
                'guests' => route('intake.guests.import', ['token' => $request->route('token')]),
                'submit' => route('intake.submit', ['token' => $request->route('token')]),
            ],
        ]);
    }

    public function save(Request $request): Response|RedirectResponse
    {
        $invitation = $this->invitation($request);

        if ($this->isLocked($invitation)) {
            return back()->with('error', 'Data sudah dikirim dan tidak bisa diubah lagi.');
        }

        $step = IntakeStep::from((string) $request->input('step'));

        /*
         * Layarnya memang tidak menampilkan langkah ini, tapi yang
         * menolak harus server: formulirnya diisi lewat XHR, dan sebuah
         * langkah yang hilang dari layar masih bisa dikirim oleh tab
         * lama yang dibuka sebelum paketnya turun.
         */
        if (! in_array($step, $this->steps($invitation), strict: true)) {
            return back()->with('error', 'Langkah ini tidak termasuk paket pesanan Anda.');
        }

        $payload = validator(
            (array) $request->input('payload', []),
            $this->rules->for($step, strict: false),
        )->validate();

        $this->wizard->save($invitation, $step, $payload);

        /*
         * Gambar OG memuat nama mempelai dan tanggal acara, jadi dua langkah
         * inilah yang membuatnya basi. Sisi admin sudah membuatnya ulang tiap
         * simpan; sampai sekarang perubahan dari customer sendiri tidak,
         * sehingga kartu pratinjau WhatsApp menyebut nama lama.
         *
         * Dikirim tertunda, bukan seketika: autosave menyimpan tiap
         * perubahan, dan GenerateOgImage mengunci dirinya sejak dikirim
         * sampai dikerjakan — jadi satu penundaan menyerap seluruh ketikan
         * dalam jendela itu menjadi satu render.
         */
        if (in_array($step, [IntakeStep::Persons, IntakeStep::Events], true)) {
            GenerateOgImage::dispatch($invitation->id)
                ->delay(now()->addSeconds(self::JEDA_OG));
        }

        /*
         * 204 tanpa badan: autosave berjalan tiap perubahan, dan mengirim
         * ulang seluruh halaman Inertia tiap ketikan akan membuat form
         * ter-render ulang di tengah pengetikan.
         */
        return response()->noContent()->withHeaders([
            'X-Intake-Completeness' => $this->completenessHeader($invitation),
        ]);
    }

    public function submit(Request $request, TransitionOrderStatus $transition): RedirectResponse
    {
        $invitation = $this->invitation($request);

        if ($this->isLocked($invitation)) {
            return back()->with('error', 'Data sudah pernah dikirim.');
        }

        if ($blockers = $this->wizard->blockers($invitation)) {
            return back()->withErrors(['submit' => implode(' ', $blockers)]);
        }

        $order = $invitation->order;

        if ($order !== null && $order->status === OrderStatus::WaitingData) {
            $transition->handle($order, OrderStatus::DataReceived, null, 'Data dikirim lewat portal.');
        }

        return back()->with('success', 'Terima kasih. Data Anda sudah kami terima.');
    }

    /**
     * Impor tamu terakhir, hanya selagi masih relevan.
     *
     * @return array<string, mixed>|null
     */
    private function impor(Invitation $invitation): ?array
    {
        $import = GuestImport::query()
            ->where('invitation_id', $invitation->id)
            ->latest('id')
            ->first();

        if ($import === null) {
            return null;
        }

        $baru = $import->finished_at === null
            || $import->finished_at->gt(now()->subMinutes(10));

        return $baru ? $import->toPanel() : null;
    }

    private function invitation(Request $request): Invitation
    {
        /** @var InvitationLink $link */
        $link = $request->attributes->get('magicLink');

        return $link->invitation;
    }

    /**
     * Portal jadi read-only setelah data dikirim (dokumen 08 §3).
     *
     * Dibaca dari status pesanan, bukan dari flag tersendiri: satu sumber
     * kebenaran, dan admin yang mengembalikan status ke waiting_data otomatis
     * membuka portalnya lagi.
     *
     * Status sebelum waiting_data tidak ikut mengunci. Customer yang membuka
     * tautannya lebih awal belum mengisi apa pun, dan menguncinya di situ
     * berarti menyuruh mereka kembali ke WhatsApp — persis yang ingin
     * dihindari portal ini.
     */
    private function isLocked(Invitation $invitation): bool
    {
        $status = $invitation->order?->status;

        return $status !== null && ! in_array($status, [
            OrderStatus::Inquiry,
            OrderStatus::Paid,
            OrderStatus::WaitingData,
        ], strict: true);
    }

    /**
     * Langkah yang benar-benar ditanyakan ke pemilik pesanan ini.
     *
     * Paket tanpa custom_music tidak boleh dimintai lagu: berkasnya
     * tidak akan pernah diputar, dan meminta sesuatu yang tidak dibeli
     * membuat pelanggan mengira ia mendapatkannya — lalu kecewa di hari
     * yang paling tidak tepat.
     *
     * @return array<int, IntakeStep>
     */
    private function steps(Invitation $invitation): array
    {
        return array_values(array_filter(
            IntakeStep::ordered(),
            fn (IntakeStep $step) => $step !== IntakeStep::Music
                || $invitation->packageAllows('custom_music'),
        ));
    }

    private function completenessHeader(Invitation $invitation): string
    {
        $langkah = $this->steps($invitation);

        // Penyebutnya ikut langkah yang ditanyakan, bukan seluruh enum:
        // "8/8" di layar yang hanya punya tujuh langkah tidak akan pernah
        // tercapai, dan yang membacanya mengira ada yang terlewat.
        $done = collect($this->wizard->completeness($invitation->refresh()))
            ->filter()
            ->keys()
            ->intersect(array_map(fn (IntakeStep $s) => $s->value, $langkah))
            ->count();

        return $done.'/'.count($langkah);
    }

    /** @return array<string, mixed> */
    private function order(Invitation $invitation): array
    {
        $order = $invitation->order;

        return [
            'code' => $order?->code,
            'package' => $order?->package->name,
            'max_photos' => $order?->package->max_photos ?? 10,
            'event_date' => $order?->event_date?->translatedFormat('j F Y'),
            'couple' => $invitation->persons->pluck('nickname')->filter()->implode(' & '),
        ];
    }

    /** @return array<string, mixed> */
    private function data(Invitation $invitation): array
    {
        $invitation->load(['persons', 'events', 'media', 'stories', 'gifts', 'guests']);

        return [
            'persons' => $invitation->persons->sortBy('sort_order')->values()
                ->map(fn (InvitationPerson $p) => [
                    'id' => $p->id,
                    'role' => $p->role->value,
                    'full_name' => $p->full_name,
                    'nickname' => $p->nickname,
                    'title_prefix' => $p->title_prefix,
                    'title_suffix' => $p->title_suffix,
                    'child_order' => $p->child_order,
                    'father_name' => $p->father_name,
                    'mother_name' => $p->mother_name,
                    'instagram' => $p->instagram,
                    'bio' => $p->bio,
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
                    'note' => $e->note,
                ])->all(),

            'media' => $invitation->media
                ->whereIn('collection', [MediaCollection::Cover, MediaCollection::Gallery])
                ->sortBy(['collection', 'sort_order'])
                ->values()
                ->map(fn (InvitationMedia $m) => [
                    'id' => $m->id,
                    'collection' => $m->collection->value,
                    'url' => $m->variantUrl(400),
                    'processed' => $m->isProcessed(),
                    'crop' => $m->crop,
                    // Pemotong perlu berkas aslinya, bukan varian yang
                    // sudah dipotong: bingkainya digeser di atas foto utuh.
                    'source_url' => $m->url(),
                    'update_url' => route('intake.media.update', [
                        'token' => request()->route('token'),
                        'media' => $m->id,
                    ]),
                ])->all(),

            'stories' => $invitation->stories->sortBy('sort_order')->values()
                ->map(fn (InvitationStory $s) => [
                    'id' => $s->id,
                    'date_label' => $s->date_label,
                    'title' => $s->title,
                    'body' => $s->body,
                ])->all(),

            'gifts' => $invitation->gifts->sortBy('sort_order')->values()
                ->map(fn (InvitationGift $g) => [
                    'id' => $g->id,
                    'type' => $g->type->value,
                    'provider' => $g->provider,
                    'account_number' => $g->account_number,
                    'account_name' => $g->account_name,
                    'address' => $g->address,
                    'note' => $g->note,
                ])->all(),

            'guests_count' => $invitation->guests->count(),
            'settings' => $invitation->settings ?? [],
        ];
    }
}
