<?php

declare(strict_types=1);

namespace App\Http\Controllers\Invitation;

use App\Http\Controllers\Controller;
use App\Models\Rsvp;
use App\Services\Invitation\InvitationLocator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WishesController extends Controller
{
    private const PER_PAGE = 10;

    public function __construct(
        private readonly InvitationLocator $locator,
    ) {}

    public function __invoke(Request $request, string $slug): JsonResponse
    {
        $lookup = $this->locator->find($slug);

        if (! $lookup->ok()) {
            return response()->json(['message' => 'Undangan tidak ditemukan.'], 404);
        }

        // Keyset pagination: id menurun, jadi halaman tidak bergeser saat ada
        // ucapan baru masuk (dokumen 04 §4).
        $before = $request->integer('before');

        $wishes = $lookup->invitation->rsvps()
            ->approved()
            ->withMessage()
            ->when($before > 0, fn ($query) => $query->where('id', '<', $before))
            ->publicOrder()
            ->limit(self::PER_PAGE + 1)
            ->get();

        $hasMore = $wishes->count() > self::PER_PAGE;
        $wishes = $wishes->take(self::PER_PAGE);

        return response()->json([
            'data' => $wishes->map(fn (Rsvp $wish) => [
                'id' => $wish->id,
                'name' => $wish->name,
                'attendance' => $wish->attendance?->value,
                'attendance_label' => $wish->attendance?->label(),
                'message' => $wish->message,
                'created_at' => $wish->created_at?->toIso8601String(),
                'created_at_human' => $wish->created_at?->diffForHumans(),
            ])->values(),
            'meta' => [
                'total' => $lookup->invitation->wishes_count,
                'next_before' => $hasMore ? $wishes->last()?->id : null,
                'has_more' => $hasMore,
            ],
        ]);
    }
}
