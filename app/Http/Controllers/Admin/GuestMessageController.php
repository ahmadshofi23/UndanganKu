<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guest;
use App\Models\GuestCategory;
use App\Models\Invitation;
use App\Services\Guest\GuestMessageBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GuestMessageController extends Controller
{
    public function __construct(
        private readonly GuestMessageBuilder $builder,
    ) {}

    public function index(Request $request, Invitation $invitation): Response
    {
        $this->authorize('manageGuests', $invitation);

        $invitation->load(['events', 'persons']);

        $categoryId = $request->integer('category') ?: null;
        $category = $categoryId !== null
            ? $invitation->guestCategories()->find($categoryId)
            : null;

        $template = $category?->wa_template ?: GuestMessageBuilder::DEFAULT_TEMPLATE;

        $guests = $invitation->guests()
            // invitation.domain ikut: invitationUrl() per tamu memakainya.
            ->with(['category', 'invitation.domain'])
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->orderBy('wa_sent_at')
            ->orderBy('name')
            ->get();

        return Inertia::render('Admin/Invitations/Messages', [
            'invitation' => [
                'id' => $invitation->id,
                'slug' => $invitation->slug,
                'title' => $invitation->title,
                'guests_url' => route('admin.guests.index', $invitation),
            ],
            'template' => $template,
            'placeholders' => collect(GuestMessageBuilder::PLACEHOLDERS)
                ->map(fn (string $label, string $token) => ['token' => $token, 'label' => $label])
                ->values(),
            'categories' => $invitation->guestCategories()->orderBy('sort_order')->get()
                ->map(fn (GuestCategory $c) => ['id' => $c->id, 'name' => $c->name]),
            'selectedCategory' => $categoryId,
            'guests' => $guests->map(fn (Guest $guest) => [
                'id' => $guest->id,
                'name' => $guest->name,
                'category' => $guest->category?->name,
                'phone' => $guest->phone,
                'sent_at' => $guest->wa_sent_at?->toIso8601String(),
                'message' => $this->builder->render($template, $guest),
                'whatsapp_url' => $this->builder->whatsappLink($guest, $this->builder->render($template, $guest)),
                'link' => $guest->invitationUrl(),
                'mark_url' => route('admin.guests.mark-sent', [$invitation, $guest]),
            ])->all(),
        ]);
    }

    public function saveTemplate(Request $request, Invitation $invitation): RedirectResponse
    {
        $this->authorize('manageGuests', $invitation);

        $validated = $request->validate([
            'category_id' => ['required', 'integer'],
            'template' => ['required', 'string', 'max:4000'],
        ]);

        $category = $invitation->guestCategories()->findOrFail((int) $validated['category_id']);
        $category->forceFill(['wa_template' => $validated['template']])->save();

        return back()->with('success', 'Template tersimpan untuk kategori '.$category->name.'.');
    }

    public function markSent(Invitation $invitation, Guest $guest): RedirectResponse
    {
        $this->authorize('manageGuests', $invitation);
        abort_unless($guest->invitation_id === $invitation->id, 404);

        $guest->forceFill(['wa_sent_at' => now()])->save();

        return back();
    }
}
