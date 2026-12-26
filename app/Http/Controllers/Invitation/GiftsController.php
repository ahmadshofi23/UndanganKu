<?php

declare(strict_types=1);

namespace App\Http\Controllers\Invitation;

use App\Http\Controllers\Controller;
use App\Models\InvitationGift;
use App\Services\Invitation\InvitationLocator;
use Illuminate\Http\JsonResponse;

/**
 * Nomor rekening dikirim hanya lewat endpoint ini, tidak pernah ada di HTML
 * awal, agar tidak ikut terbaca perayap atau pratinjau tautan (dokumen 12 §6).
 */
class GiftsController extends Controller
{
    public function __construct(
        private readonly InvitationLocator $locator,
    ) {}

    public function __invoke(string $slug): JsonResponse
    {
        $lookup = $this->locator->find($slug);

        if (! $lookup->ok()) {
            return response()->json(['message' => 'Undangan tidak ditemukan.'], 404);
        }

        $gifts = $lookup->invitation->gifts()->with('qr')->get();

        return response()->json([
            'data' => $gifts->map(fn (InvitationGift $gift) => [
                'type' => $gift->type->value,
                'provider' => $gift->provider,
                'account_number' => $gift->account_number,
                'account_name' => $gift->account_name,
                'address' => $gift->address,
                'note' => $gift->note,
                'qr_url' => $gift->qr?->url(),
            ])->values(),
        ])->header('Cache-Control', 'no-store');
    }
}
