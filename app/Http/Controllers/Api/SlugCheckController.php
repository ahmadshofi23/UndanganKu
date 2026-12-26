<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Order\SlugAvailability;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SlugCheckController extends Controller
{
    public function __invoke(Request $request, SlugAvailability $slugs): JsonResponse
    {
        $validated = $request->validate([
            'slug' => ['required', 'string', 'max:140'],
        ]);

        return response()->json([
            'data' => $slugs->check($validated['slug'])->toArray(),
        ]);
    }
}
