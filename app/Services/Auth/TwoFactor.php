<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/**
 * Autentikasi dua faktor berbasis TOTP (dokumen 12 §6).
 *
 * Rahasia dan kode pemulihan disimpan terenkripsi lewat cast model. Kode
 * pemulihan dihabiskan sekali pakai: kode yang masih berlaku setelah dipakai
 * adalah kata sandi kedua yang tertulis di secarik kertas.
 */
class TwoFactor
{
    private const RECOVERY_CODE_COUNT = 8;

    public function __construct(
        private readonly Google2FA $google2fa,
    ) {}

    /** Buat rahasia baru dan kode pemulihannya, belum diaktifkan. */
    public function generate(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => $this->google2fa->generateSecretKey(),
            'two_factor_recovery_codes' => $this->recoveryCodes(),
            // Belum dikonfirmasi: rahasia yang belum dibuktikan tidak boleh
            // mengunci siapa pun keluar dari dashboardnya sendiri.
            'two_factor_confirmed_at' => null,
        ])->save();
    }

    public function confirm(User $user, string $code): bool
    {
        if ($user->two_factor_secret === null || ! $this->verifyTotp($user, $code)) {
            return false;
        }

        $user->forceFill(['two_factor_confirmed_at' => now()])->save();

        return true;
    }

    public function disable(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
    }

    public function isEnabled(User $user): bool
    {
        return $user->two_factor_secret !== null && $user->two_factor_confirmed_at !== null;
    }

    /**
     * Periksa kode TOTP atau kode pemulihan.
     *
     * Keduanya diterima di satu pintu supaya layar verifikasi hanya punya
     * satu kolom: orang yang kehilangan ponselnya sedang panik, dan menyuruh
     * mereka memilih jenis kode lebih dulu tidak membantu.
     */
    public function verify(User $user, string $code): bool
    {
        $code = trim($code);

        if ($code === '') {
            return false;
        }

        return $this->verifyTotp($user, $code) || $this->consumeRecoveryCode($user, $code);
    }

    /** SVG QR untuk dipindai aplikasi autentikator. */
    public function qrSvg(User $user): ?string
    {
        if ($user->two_factor_secret === null) {
            return null;
        }

        $url = $this->google2fa->getQRCodeUrl(
            (string) config('app.name'),
            $user->email,
            $user->two_factor_secret,
        );

        $writer = new Writer(new ImageRenderer(
            new RendererStyle(192, 0),
            new SvgImageBackEnd,
        ));

        return $writer->writeString($url);
    }

    /** @return array<int, string> */
    public function recoveryCodesFor(User $user): array
    {
        $codes = $user->two_factor_recovery_codes;

        return is_array($codes) ? array_values(array_filter($codes, is_string(...))) : [];
    }

    /** @return array<int, string> */
    public function regenerateRecoveryCodes(User $user): array
    {
        $codes = $this->recoveryCodes();

        $user->forceFill(['two_factor_recovery_codes' => $codes])->save();

        return $codes;
    }

    private function verifyTotp(User $user, string $code): bool
    {
        if ($user->two_factor_secret === null) {
            return false;
        }

        // Jendela 1 (±30 detik): jam ponsel yang meleset sedikit adalah hal
        // biasa, dan menolaknya hanya memindahkan masalah ke kode pemulihan.
        return $this->google2fa->verifyKey($user->two_factor_secret, $code, 1) !== false;
    }

    private function consumeRecoveryCode(User $user, string $code): bool
    {
        $codes = $this->recoveryCodesFor($user);
        $normalised = strtoupper($code);

        $index = array_search($normalised, array_map('strtoupper', $codes), strict: true);

        if ($index === false) {
            return false;
        }

        // Dihabiskan dalam transaksi: dua permintaan bersamaan dengan kode
        // yang sama tidak boleh dua-duanya lolos.
        return DB::transaction(function () use ($user, $codes, $index): bool {
            $fresh = $user->newQuery()->lockForUpdate()->find($user->id);

            if ($fresh === null || ! in_array($codes[$index], $this->recoveryCodesFor($fresh), strict: true)) {
                return false;
            }

            unset($codes[$index]);

            $fresh->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();
            $user->setRawAttributes($fresh->getAttributes(), sync: true);

            return true;
        });
    }

    /** @return array<int, string> */
    private function recoveryCodes(): array
    {
        return collect(range(1, self::RECOVERY_CODE_COUNT))
            ->map(fn (): string => Str::upper(Str::random(5)).'-'.Str::upper(Str::random(5)))
            ->all();
    }
}
