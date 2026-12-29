<?php

declare(strict_types=1);

namespace App\Http\Controllers\Infra;

use App\Http\Controllers\Controller;
use App\Services\Invitation\CustomDomainResolver;
use App\Services\Invitation\HostNormalizer;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Gerbang TLS on-demand untuk Caddy.
 *
 * Caddy menerbitkan sertifikat begitu permintaan HTTPS pertama masuk
 * untuk sebuah host, tapi hanya setelah bertanya ke sini. Tanpa gerbang
 * ini siapa pun bisa mengarahkan domainnya ke IP server dan memaksa
 * kami meminta sertifikat atas namanya — Let's Encrypt membatasi jumlah
 * permintaan gagal per akun, jadi beberapa menit penyalahgunaan bisa
 * membekukan penerbitan untuk pelanggan yang sah.
 *
 * Jawabannya sengaja tipis: 200 berarti boleh, apa pun selain itu
 * berarti tidak. Caddy tidak membaca isinya.
 */
class CaddyAskController extends Controller
{
    public function __invoke(Request $request, CustomDomainResolver $resolver): Response
    {
        $host = HostNormalizer::normalize((string) $request->query('domain', ''));

        if ($host === null) {
            return response('', 400);
        }

        /*
         * Domain aplikasi sendiri tidak pernah tercatat sebagai domain
         * kustom — slugFor() justru menolaknya — padahal justru itu yang
         * paling butuh sertifikat.
         */
        $boleh = HostNormalizer::reserved($host) || $resolver->slugFor($host) !== null;

        return response('', $boleh ? 200 : 404);
    }
}
