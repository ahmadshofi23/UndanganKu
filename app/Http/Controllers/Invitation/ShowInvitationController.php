<?php

declare(strict_types=1);

namespace App\Http\Controllers\Invitation;

use App\Http\Controllers\Controller;
use App\Jobs\RecordInvitationVisit;
use App\Services\Guest\GuestResolver;
use App\Services\Invitation\InvitationAccess;
use App\Services\Invitation\InvitationLocator;
use App\Services\Invitation\RenderContextFactory;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ShowInvitationController extends Controller
{
    public function __construct(
        private readonly InvitationLocator $locator,
        private readonly GuestResolver $guestResolver,
        private readonly RenderContextFactory $contextFactory,
    ) {}

    public function __invoke(Request $request, string $slug): Response
    {
        $lookup = $this->locator->find($slug);

        if ($lookup->access === InvitationAccess::NotFound) {
            return response()->view('invitation.states.not-found', [], 404);
        }

        $invitation = $lookup->invitation;

        if ($lookup->access === InvitationAccess::Gone) {
            return response()->view('invitation.states.expired', [
                'invitation' => $invitation,
            ], 410);
        }

        $guest = $this->guestResolver->resolve($invitation, $request->query('to'));
        $context = $this->contextFactory->make($invitation, $guest);

        if (! $invitation->is_demo) {
            /*
             * dispatch() sebagai fungsi, bukan method pada instance.
             * Dispatchable::dispatch() itu statis: memanggilnya lewat
             * `->` pada hasil ::for() justru membuat job kedua tanpa
             * satu pun argumen, dan konstruktornya melempar — jadi
             * setiap kunjungan ke undangan sungguhan berakhir 500.
             * Tidak pernah terlihat karena semua undangan di dev adalah
             * demo, dan cabang ini hanya jalan untuk yang bukan demo.
             */
            dispatch(RecordInvitationVisit::for(
                $invitation,
                $guest->guest,
                $request->headers->get('referer'),
                $this->device($request),
            ));
        }

        return response()->view('invitation.show', ['ctx' => $context]);
    }

    private function device(Request $request): string
    {
        $agent = (string) $request->userAgent();

        return match (true) {
            str_contains($agent, 'iPad'), str_contains($agent, 'Tablet') => 'tablet',
            str_contains($agent, 'Mobi'), str_contains($agent, 'Android') => 'mobile',
            default => 'desktop',
        };
    }
}
