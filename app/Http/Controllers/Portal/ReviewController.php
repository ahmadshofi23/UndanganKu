<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\InvitationLink;
use App\Models\Order;
use App\Services\Invitation\RenderContextFactory;
use App\Services\Order\RevisionQuota;
use App\Services\Order\TransitionOrderStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ReviewController extends Controller
{
    /**
     * Bagian undangan yang bisa dikomentari.
     *
     * Daftar tetap, bukan diambil dari section yang aktif di tema: customer
     * menyebut bagian dengan kata sehari-hari, dan nama section internal
     * ("hero", "cta") tidak berarti apa-apa bagi mereka.
     */
    private const SECTIONS = [
        'mempelai' => 'Nama & data mempelai',
        'acara' => 'Waktu & tempat acara',
        'foto' => 'Foto sampul & galeri',
        'cerita' => 'Perjalanan cinta',
        'hadiah' => 'Hadiah',
        'musik' => 'Musik',
        'tampilan' => 'Warna, huruf, tata letak',
        'lainnya' => 'Lainnya',
    ];

    public function __construct(
        private readonly RevisionQuota $quota,
    ) {}

    public function show(Request $request): InertiaResponse
    {
        $invitation = $this->invitation($request);
        $order = $invitation->order;

        return Inertia::render('Portal/Review', [
            'couple' => $invitation->persons->pluck('nickname')->filter()->implode(' & '),
            'code' => $order?->code,
            'previewUrl' => route('review.preview', ['token' => $request->route('token')]),
            'sections' => collect(self::SECTIONS)
                ->map(fn (string $label, string $key) => ['key' => $key, 'label' => $label])
                ->values()->all(),
            'quota' => $order === null ? null : [
                'limit' => $this->quota->limit($order),
                'used' => $this->quota->used($order),
                'remaining' => $this->quota->remaining($order),
                'exhausted' => $this->quota->isExhausted($order),
                'message' => $this->quota->message($order),
            ],
            'decided' => $order !== null && $order->status !== OrderStatus::InReview,
            'status' => $order?->status->label(),
            'urls' => [
                'revision' => route('review.revision', ['token' => $request->route('token')]),
                'approve' => route('review.approve', ['token' => $request->route('token')]),
            ],
        ]);
    }

    /**
     * Undangan asli, dirender dengan spanduk pratinjau dan RSVP dimatikan.
     *
     * Konteksnya dibangun lewat RenderContextFactory yang sama dengan halaman
     * tamu, supaya yang disetujui customer benar-benar sama dengan yang akan
     * dilihat tamu.
     */
    public function preview(Request $request, RenderContextFactory $contexts): Response
    {
        return response()
            ->view('invitation.show', [
                'ctx' => $contexts->make($this->invitation($request), null, preview: true),
            ])
            ->header('Cache-Control', 'no-store')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function revision(Request $request, TransitionOrderStatus $transition): RedirectResponse
    {
        $order = $this->order($request);

        if ($order === null || $order->status !== OrderStatus::InReview) {
            return back()->withErrors(['items' => 'Undangan ini sedang tidak dalam tahap review.']);
        }

        if ($this->quota->isExhausted($order)) {
            return back()->withErrors(['items' => $this->quota->message($order)]);
        }

        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.section' => ['required', 'string', 'in:'.implode(',', array_keys(self::SECTIONS))],
            'items.*.note' => ['required', 'string', 'max:1000'],
        ], [
            'items.required' => 'Tuliskan minimal satu catatan revisi.',
            'items.*.note.required' => 'Catatan revisi tidak boleh kosong.',
        ]);

        $items = array_map(fn (array $item) => [
            'section' => $item['section'],
            'label' => self::SECTIONS[$item['section']],
            'note' => $item['note'],
        ], $validated['items']);

        $order->increment('revisions_used');

        $transition->handle(
            $order->refresh(),
            OrderStatus::InProgress,
            null,
            count($items) === 1
                ? '1 catatan revisi dari customer.'
                : count($items).' catatan revisi dari customer.',
            ['revisions' => $items],
        );

        return back()->with('success', 'Catatan revisi Anda sudah kami terima.');
    }

    public function approve(Request $request, TransitionOrderStatus $transition): RedirectResponse
    {
        $order = $this->order($request);

        if ($order === null || $order->status !== OrderStatus::InReview) {
            return back()->withErrors(['approve' => 'Undangan ini sedang tidak dalam tahap review.']);
        }

        $transition->handle($order, OrderStatus::Approved, null, 'Disetujui customer lewat halaman review.');

        return back()->with('success', 'Terima kasih. Undangan Anda akan segera kami terbitkan.');
    }

    private function invitation(Request $request): Invitation
    {
        /** @var InvitationLink $link */
        $link = $request->attributes->get('magicLink');

        return $link->invitation;
    }

    private function order(Request $request): ?Order
    {
        return $this->invitation($request)->order;
    }
}
