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
            'file' => ['nullable', 'file', 'mimes:csv,txt,xlsx,ods', 'max:2048'],
            'category_id' => ['nullable', 'integer'],
        ], [
            'file.mimes' => 'Berkas harus XLSX, ODS, atau CSV.',
            'file.max' => 'Ukuran berkas melebihi 2 MB.',
        ]);

        $rows = $this->importer->rowsFrom(
            $validated['raw'] ?? null,
            $request->file('file'),
        );

        if ($rows === []) {
            return back()->withErrors([
                'raw' => 'Tidak ada baris tamu yang terbaca. Tempelkan daftarnya atau unggah berkas XLSX/CSV.',
            ]);
        }

        $import = $this->importer->run($invitation, $rows, $validated['category_id'] ?? null, 'admin');

        if ($import->status->isRunning()) {
            return back()->with(
                'success',
                "Daftar {$import->total} tamu sedang diproses di latar belakang. "
                    .'Halaman ini akan memberi tahu begitu selesai.',
            );
        }

        $message = "{$import->imported} tamu ditambahkan.";

        if ($import->skipped > 0) {
            $message .= " {$import->skipped} dilewati karena namanya sudah ada.";
        }

        return back()->with('success', $message);
    }
}
