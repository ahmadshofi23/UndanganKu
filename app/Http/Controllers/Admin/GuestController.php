<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\Attendance;
use App\Http\Controllers\Controller;
use App\Models\Guest;
use App\Models\GuestCategory;
use App\Models\GuestImport;
use App\Models\Invitation;
use App\Models\Rsvp;
use App\Services\Order\PhoneNormalizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GuestController extends Controller
{
    public function index(Request $request, Invitation $invitation): Response
    {
        $this->authorize('manageGuests', $invitation);

        $filters = [
            'category' => $request->integer('category') ?: null,
            'opened' => $request->string('opened')->value() ?: null,
            'sent' => $request->string('sent')->value() ?: null,
            'rsvp' => $request->string('rsvp')->value() ?: null,
            'vip' => $request->boolean('vip'),
            'search' => $request->string('search')->value() ?: null,
        ];

        $guests = $invitation->guests()
            // invitation.domain ikut: invitationUrl() dipanggil per tamu,
            // dan tanpa ini tiap baris memicu kueri domainnya sendiri.
            ->with(['category', 'rsvp', 'invitation.domain'])
            ->when($filters['category'], fn (Builder $q, int $v) => $q->where('category_id', $v))
            ->when($filters['opened'] === 'yes', fn (Builder $q) => $q->opened())
            ->when($filters['opened'] === 'no', fn (Builder $q) => $q->unopened())
            ->when($filters['sent'] === 'yes', fn (Builder $q) => $q->whereNotNull('wa_sent_at'))
            ->when($filters['sent'] === 'no', fn (Builder $q) => $q->whereNull('wa_sent_at'))
            ->when($filters['rsvp'] === 'none', fn (Builder $q) => $q->whereDoesntHave('rsvp'))
            ->when(in_array($filters['rsvp'], ['hadir', 'tidak', 'ragu'], true),
                fn (Builder $q) => $q->whereHas('rsvp', fn ($r) => $r->where('attendance', $filters['rsvp'])))
            ->when($filters['vip'], fn (Builder $q) => $q->where('is_vip', true))
            ->when($filters['search'], fn (Builder $q, string $v) => $q->where('name', 'ilike', "%{$v}%"))
            ->orderBy('name')
            ->paginate(50)
            ->withQueryString();

        return Inertia::render('Admin/Invitations/Guests', [
            'invitation' => [
                'id' => $invitation->id,
                'slug' => $invitation->slug,
                'title' => $invitation->title,
                'edit_url' => route('admin.invitations.edit', $invitation),
                'message_url' => route('admin.guests.message', $invitation),
                // Ditampilkan hanya bila paketnya memuat check-in QR:
                // halaman kehadiran tidak akan pernah berisi apa pun
                // untuk pesanan yang tidak memakainya.
                'attendance_url' => (bool) data_get($invitation->order?->package->features, 'qr_checkin', false)
                    ? route('admin.attendance.index', $invitation)
                    : null,

                // Buku ucapan hanya muncul kalau ada yang bisa dibukukan;
                // PDF berisi sampul dan halaman kosong bukan kenang-kenangan.
                'wish_book_url' => Rsvp::where('invitation_id', $invitation->id)
                    ->approved()->withMessage()->exists()
                    ? route('admin.wish-book', $invitation)
                    : null,
            ],
            'guests' => [
                'data' => collect($guests->items())->map(fn (Guest $guest) => $this->row($guest))->all(),
                'links' => $guests->linkCollection()->all(),
                'total' => $guests->total(),
            ],
            'import' => $this->impor($invitation),
            'categories' => $invitation->guestCategories()->orderBy('sort_order')->get()
                ->map(fn (GuestCategory $c) => ['id' => $c->id, 'name' => $c->name, 'color' => $c->color]),
            'filters' => $filters,
            'summary' => $this->summary($invitation),
        ]);
    }

    /**
     * Impor terakhir, hanya selagi masih relevan.
     *
     * Impor besar berjalan di antrean, jadi hasilnya tidak bisa dibawa
     * respons unggahannya. Yang sudah lama selesai disembunyikan: panel
     * yang menetap akan jadi perabot, bukan kabar.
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

    /** @return array<string, mixed> */
    private function row(Guest $guest): array
    {
        return [
            'id' => $guest->id,
            'name' => $guest->name,
            'token' => $guest->token,
            'category' => $guest->category?->name,
            'category_color' => $guest->category?->color,
            'phone' => $guest->phone,
            'quota' => $guest->quota,
            'table_number' => $guest->table_number,
            'is_vip' => $guest->is_vip,
            'opened_at' => $guest->opened_at?->toIso8601String(),
            'opened_count' => $guest->opened_count,
            'wa_sent_at' => $guest->wa_sent_at?->toIso8601String(),
            'rsvp' => $guest->rsvp === null ? null : [
                'attendance' => $guest->rsvp->attendance->value,
                'label' => $guest->rsvp->attendance->label(),
                'headcount' => $guest->rsvp->headcount,
            ],
            'url' => $guest->invitationUrl(),
        ];
    }

    /**
     * Angka headcount inilah yang dipakai customer untuk katering
     * (dokumen 09 §5), jadi dihitung dari RSVP yang hadir saja.
     *
     * @return array<string, int>
     */
    private function summary(Invitation $invitation): array
    {
        $rsvps = $invitation->rsvps()->get();

        return [
            'total' => $invitation->guests()->count(),
            'opened' => $invitation->guests()->opened()->count(),
            'sent' => $invitation->guests()->whereNotNull('wa_sent_at')->count(),
            'hadir' => $rsvps->where('attendance', Attendance::Hadir)->count(),
            'tidak' => $rsvps->where('attendance', Attendance::Tidak)->count(),
            'ragu' => $rsvps->where('attendance', Attendance::Ragu)->count(),
            'headcount' => (int) $rsvps->where('attendance', Attendance::Hadir)->sum('headcount'),
        ];
    }

    public function store(Request $request, Invitation $invitation): RedirectResponse
    {
        $this->authorize('manageGuests', $invitation);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:160'],
            'category_id' => ['nullable', 'integer'],
            'phone' => ['nullable', 'string', 'max:30'],
            'quota' => ['required', 'integer', 'min:1', 'max:20'],
            'table_number' => ['nullable', 'string', 'max:20'],
            'is_vip' => ['boolean'],
            'note' => ['nullable', 'string', 'max:200'],
        ]);

        $invitation->guests()->create([
            ...$validated,
            'phone' => filled($validated['phone'] ?? null)
                ? PhoneNormalizer::normalize($validated['phone'])
                : null,
            'token' => Guest::generateToken(),
        ]);

        return back()->with('success', 'Tamu ditambahkan.');
    }

    public function update(Request $request, Invitation $invitation, Guest $guest): RedirectResponse
    {
        $this->authorize('manageGuests', $invitation);
        abort_unless($guest->invitation_id === $invitation->id, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:160'],
            'category_id' => ['nullable', 'integer'],
            'phone' => ['nullable', 'string', 'max:30'],
            'quota' => ['required', 'integer', 'min:1', 'max:20'],
            'table_number' => ['nullable', 'string', 'max:20'],
            'is_vip' => ['boolean'],
            'note' => ['nullable', 'string', 'max:200'],
        ]);

        // Token tidak pernah diubah: tautannya mungkin sudah dikirim.
        $guest->forceFill([
            ...$validated,
            'phone' => filled($validated['phone'] ?? null)
                ? PhoneNormalizer::normalize($validated['phone'])
                : null,
        ])->save();

        return back()->with('success', 'Perubahan tersimpan');
    }

    public function destroy(Invitation $invitation, Guest $guest): RedirectResponse
    {
        $this->authorize('manageGuests', $invitation);
        abort_unless($guest->invitation_id === $invitation->id, 404);

        $guest->delete();

        return back()->with('success', 'Tamu dihapus.');
    }

    public function bulk(Request $request, Invitation $invitation): RedirectResponse
    {
        $this->authorize('manageGuests', $invitation);

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
            'action' => ['required', 'in:category,quota,delete,mark_sent'],
            'category_id' => ['nullable', 'integer'],
            'quota' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        // Dibatasi ke undangan ini, supaya id dari undangan lain tidak
        // bisa diselipkan lewat request.
        $query = $invitation->guests()->whereIn('id', $validated['ids']);

        match ((string) $validated['action']) {
            'category' => $query->update(['category_id' => $validated['category_id']]),
            'quota' => $query->update(['quota' => $validated['quota'] ?? 1]),
            'mark_sent' => $query->update(['wa_sent_at' => now()]),
            'delete' => $query->delete(),
            default => null,
        };

        return back()->with('success', 'Perubahan diterapkan.');
    }
}
