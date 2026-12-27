<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\InvitationLink;
use App\Services\Guest\GuestImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class IntakeGuestController extends Controller
{
    public function __construct(
        private readonly GuestImporter $importer,
    ) {}

    public function store(Request $request): RedirectResponse
    {
        $invitation = $this->invitation($request);

        $validated = $request->validate([
            'raw' => ['nullable', 'string', 'max:200000'],
            'file' => ['nullable', 'file', 'mimes:csv,txt,xlsx,ods', 'max:2048'],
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

        $import = $this->importer->run($invitation, $rows, null, 'portal');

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

    private function invitation(Request $request): Invitation
    {
        /** @var InvitationLink $link */
        $link = $request->attributes->get('magicLink');

        return $link->invitation;
    }
}
