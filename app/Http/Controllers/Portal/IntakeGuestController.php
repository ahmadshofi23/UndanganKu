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
            'file' => ['nullable', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $raw = $validated['raw'] ?? null;

        if ($request->hasFile('file')) {
            $raw = (string) file_get_contents($request->file('file')->getRealPath());
        }

        if (blank($raw)) {
            return back()->withErrors(['raw' => 'Tempelkan daftar tamu atau unggah berkas CSV.']);
        }

        $import = $this->importer->run($invitation, $raw, null, 'portal');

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
