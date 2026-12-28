<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Invitation\ShowInvitationController;
use App\Services\Invitation\CustomDomainResolver;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Response as InertiaResponse;

/**
 * Akar situs: etalase, atau undangan bila diminta lewat domain kustom.
 *
 * Percabangannya di sini, bukan di HomeController, supaya etalase tetap
 * satu hal yang sederhana — dan supaya yang membaca rute `/` langsung
 * melihat bahwa alamat ini punya dua arti.
 */
class RootController extends Controller
{
    public function __invoke(
        Request $request,
        CustomDomainResolver $resolver,
        HomeController $home,
        ShowInvitationController $invitation,
    ): Response|InertiaResponse {
        $slug = $resolver->slugFor($request->getHost());

        return $slug === null
            ? $home()
            : $invitation($request, $slug);
    }
}
