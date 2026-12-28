<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\InvitationDomain;
use App\Models\Order;
use App\Services\Invitation\CustomDomainResolver;
use App\Services\Invitation\HostNormalizer;
use App\Services\Invitation\VerifyDomain;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class InvitationDomainController extends Controller
{
    public function store(Request $request, Order $order, CustomDomainResolver $resolver): RedirectResponse
    {
        $invitation = $this->guard($order);

        if ($invitation instanceof RedirectResponse) {
            return $invitation;
        }

        $validated = $request->validate(['host' => ['required', 'string', 'max:253']]);

        $host = HostNormalizer::normalize($validated['host']);

        if ($host === null) {
            return back()->withErrors(['host' => 'Itu bukan nama domain yang sah.']);
        }

        /*
         * Penjaga terpenting di sini. Tanpanya, menambahkan host
         * aplikasi sendiri akan membelokkan seluruh situs — etalase dan
         * dashboard admin sekalian — ke satu undangan.
         */
        if (HostNormalizer::reserved($host)) {
            return back()->withErrors(['host' => 'Domain itu milik aplikasi dan tidak bisa dipakai.']);
        }

        $dipakai = InvitationDomain::where('host', $host)
            ->where('invitation_id', '!=', $invitation->id)
            ->exists();

        if ($dipakai) {
            return back()->withErrors(['host' => 'Domain itu sudah dipakai undangan lain.']);
        }

        $lama = $invitation->domain?->host;

        /*
         * Token baru tiap kali hostnya berubah: token lama sudah pernah
         * ditulis di DNS domain sebelumnya, dan memakainya ulang berarti
         * pemilik domain lama bisa ikut memverifikasi yang baru.
         */
        InvitationDomain::updateOrCreate(
            ['invitation_id' => $invitation->id],
            [
                'host' => $host,
                'verification_token' => InvitationDomain::freshToken(),
                'verified_at' => null,
                'last_checked_at' => null,
            ],
        );

        if ($lama !== null) {
            $resolver->forget($lama);
        }

        $resolver->forget($host);

        return back()->with('success', 'Domain disimpan. Tambahkan record TXT-nya, lalu verifikasi.');
    }

    public function verify(Order $order, VerifyDomain $verifier, CustomDomainResolver $resolver): RedirectResponse
    {
        $invitation = $this->guard($order);

        if ($invitation instanceof RedirectResponse) {
            return $invitation;
        }

        $domain = $invitation->domain;

        if ($domain === null) {
            return back()->withErrors(['host' => 'Belum ada domain untuk diverifikasi.']);
        }

        $berhasil = $verifier->handle($domain);
        $resolver->forget($domain->host);

        return $berhasil
            ? back()->with('success', 'Domain terverifikasi.')
            : back()->withErrors([
                'host' => 'Record TXT-nya belum ditemukan. Perubahan DNS bisa butuh beberapa jam.',
            ]);
    }

    public function destroy(Order $order, CustomDomainResolver $resolver): RedirectResponse
    {
        $invitation = $this->guard($order);

        if ($invitation instanceof RedirectResponse) {
            return $invitation;
        }

        $domain = $invitation->domain;

        if ($domain !== null) {
            $host = $domain->host;
            $domain->delete();
            $resolver->forget($host);
        }

        return back()->with('success', 'Domain dilepas.');
    }

    /** @return Invitation|RedirectResponse */
    private function guard(Order $order)
    {
        $invitation = $order->invitation;

        if ($invitation === null) {
            return back()->withErrors(['host' => 'Pesanan ini belum punya undangan.']);
        }

        $this->authorize('manageDomain', $invitation);

        // Fitur berbayar: paket yang tidak memuatnya tidak boleh diam-diam
        // mendapatkannya lewat halaman admin.
        if (! (bool) data_get($order->package->features, 'custom_domain', false)) {
            return back()->withErrors([
                'host' => 'Paket '.$order->package->name.' tidak memuat domain kustom.',
            ]);
        }

        return $invitation;
    }
}
