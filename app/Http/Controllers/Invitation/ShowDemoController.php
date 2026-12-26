<?php

declare(strict_types=1);

namespace App\Http\Controllers\Invitation;

use App\Http\Controllers\Controller;
use App\Models\Theme;
use App\Services\Guest\GuestResolver;
use App\Services\Invitation\InvitationLocator;
use App\Services\Invitation\RenderContextFactory;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Demo tema: undangan `is_demo` yang memakai sample_data jenis acara.
 * Tamu demo tetap bisa mencoba RSVP (dokumen 08 §2).
 */
class ShowDemoController extends Controller
{
    public function __construct(
        private readonly InvitationLocator $locator,
        private readonly GuestResolver $guestResolver,
        private readonly RenderContextFactory $contextFactory,
    ) {}

    public function __invoke(Request $request, string $demoSlug): Response
    {
        $theme = Theme::query()->where('demo_slug', $demoSlug)->first();

        if ($theme === null) {
            throw new NotFoundHttpException;
        }

        $lookup = $this->locator->find($demoSlug);

        if (! $lookup->ok() || ! $lookup->invitation->is_demo) {
            return response()->view('invitation.states.not-found', [], 404);
        }

        $guest = $this->guestResolver->resolve(
            $lookup->invitation,
            $request->query('to', 'Bapak/Ibu Budi Santoso'),
        );

        return response()->view('invitation.show', [
            'ctx' => $this->contextFactory->make($lookup->invitation, $guest),
        ]);
    }
}
