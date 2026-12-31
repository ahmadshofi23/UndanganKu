<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Services\Invitation\WishBookDelivery;
use Symfony\Component\HttpFoundation\Response;

class WishBookController extends Controller
{
    public function __invoke(Invitation $invitation, WishBookDelivery $delivery): Response
    {
        $this->authorize('view', $invitation);

        return $delivery($invitation);
    }
}
