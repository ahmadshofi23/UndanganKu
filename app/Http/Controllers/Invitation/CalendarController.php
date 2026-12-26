<?php

declare(strict_types=1);

namespace App\Http\Controllers\Invitation;

use App\Http\Controllers\Controller;
use App\Models\InvitationEvent;
use App\Services\Calendar\IcsBuilder;
use App\Services\Invitation\InvitationLocator;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class CalendarController extends Controller
{
    public function __construct(
        private readonly InvitationLocator $locator,
        private readonly IcsBuilder $ics,
    ) {}

    public function __invoke(string $slug, int $event): Response
    {
        $lookup = $this->locator->find($slug);

        if (! $lookup->ok()) {
            throw new NotFoundHttpException;
        }

        $invitationEvent = InvitationEvent::query()
            ->where('invitation_id', $lookup->invitation->id)
            ->whereKey($event)
            ->first();

        if ($invitationEvent === null) {
            throw new NotFoundHttpException;
        }

        $filename = Str::slug("{$lookup->invitation->slug}-{$invitationEvent->name}").'.ics';

        return response($this->ics->build($invitationEvent, $lookup->invitation->title), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
