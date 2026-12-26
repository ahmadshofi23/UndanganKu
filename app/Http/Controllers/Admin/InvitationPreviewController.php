<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Services\Invitation\RenderContextFactory;
use Illuminate\Http\Response;

/**
 * Pratinjau undangan di dalam editor.
 *
 * Yang dirender adalah halaman undangan yang sebenarnya, bukan tiruan —
 * pratinjau yang berbeda dari hasil akhir lebih berbahaya daripada tidak
 * ada pratinjau sama sekali.
 */
class InvitationPreviewController extends Controller
{
    public function __invoke(Invitation $invitation, RenderContextFactory $contexts): Response
    {
        $this->authorize('view', $invitation);

        return response()
            ->view('invitation.show', [
                'ctx' => $contexts->make($invitation, null, preview: true),
            ])
            // Pratinjau tidak boleh pernah tersimpan di cache peramban:
            // admin menyimpan lalu langsung ingin melihat hasilnya.
            ->header('Cache-Control', 'no-store');
    }
}
