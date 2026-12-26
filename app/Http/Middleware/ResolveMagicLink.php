<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\MagicLinkType;
use App\Models\InvitationLink;
use App\Services\Order\WhatsAppMessage;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menukar token di URL dengan InvitationLink yang sah.
 *
 * Tiga penolakan dibedakan karena artinya berbeda bagi customer: token asing
 * (404) berarti tautannya salah salin, dicabut (403) berarti admin sengaja
 * mematikannya, kedaluwarsa (410) berarti tautannya masih benar dan tinggal
 * diperpanjang. Menyamakan ketiganya membuat customer menebak-nebak.
 */
class ResolveMagicLink
{
    public function __construct(
        private readonly WhatsAppMessage $whatsapp,
    ) {}

    public function handle(Request $request, Closure $next, string $type): Response
    {
        $expected = MagicLinkType::from($type);

        $link = InvitationLink::query()
            ->with('invitation')
            ->where('token', (string) $request->route('token'))
            ->where('type', $expected)
            ->first();

        if ($link === null) {
            return response()->view('portal.states.not-found', [], 404);
        }

        if ($link->isRevoked()) {
            return response()->view('portal.states.revoked', [
                'link' => $link,
                'whatsapp' => $this->whatsapp->link('Halo, tautan pengisian data saya sudah tidak aktif.'),
            ], 403);
        }

        if ($link->isExpired()) {
            return response()->view('portal.states.expired', [
                'link' => $link,
                'whatsapp' => $this->whatsapp->link(
                    'Halo, tautan pengisian data saya sudah kedaluwarsa. Mohon dikirim ulang.',
                ),
            ], 410);
        }

        // Hanya kunjungan halaman yang dihitung; autosave akan membuat
        // angkanya tidak berarti apa-apa.
        if ($request->isMethodSafe()) {
            $link->markOpened();
        }

        $request->attributes->set('magicLink', $link);

        return $next($request);
    }
}
