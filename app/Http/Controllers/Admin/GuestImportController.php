<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Services\Guest\GuestImporter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GuestImportController extends Controller
{
    public function __construct(
        private readonly GuestImporter $importer,
    ) {}

    /** Pratinjau 10 baris pertama sebelum dieksekusi (dokumen 09 §5). */
    public function preview(Request $request, Invitation $invitation): JsonResponse
    {
        $this->authorize('manageGuests', $invitation);

        $validated = $request->validate([
            'raw' => ['required', 'string', 'max:200000'],
        ]);

        $rows = $this->importer->parse($validated['raw']);

        return response()->json([
            'data' => [
                'total' => count($rows),
                'rows' => array_slice($rows, 0, 10),
            ],
        ]);
    }

    public function store(Request $request, Invitation $invitation): RedirectResponse
    {
        $this->authorize('manageGuests', $invitation);

        $validated = $request->validate([
            'raw' => ['nullable', 'string', 'max:200000'],
            'file' => ['nullable', 'file', 'mimes:csv,txt', 'max:2048'],
            'category_id' => ['nullable', 'integer'],
        ]);

        $raw = $validated['raw'] ?? null;

        if ($request->hasFile('file')) {
            $raw = (string) file_get_contents($request->file('file')->getRealPath());
        }

        if (blank($raw)) {
            return back()->withErrors(['raw' => 'Tempelkan daftar tamu atau unggah berkas CSV.']);
        }

        $result = $this->importer->import(
            $invitation,
            $this->importer->parse($raw),
            $validated['category_id'] ?? null,
        );

        $message = "{$result['imported']} tamu ditambahkan.";

        if ($result['skipped'] > 0) {
            $message .= " {$result['skipped']} dilewati karena namanya sudah ada.";
        }

        return back()->with('success', $message);
    }
}
