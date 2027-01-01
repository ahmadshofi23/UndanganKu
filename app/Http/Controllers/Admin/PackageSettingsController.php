<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\ThemeTier;
use App\Http\Controllers\Controller;
use App\Models\Package;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Paket & tier (dokumen 09 §10).
 *
 * Di sinilah sebuah tier punya arti: `theme_tier` menentukan tema tier mana
 * yang terbuka untuk pembeli paket ini (Package::allowsTheme lewat
 * ThemeTier::allows). Tanpa halaman ini, tier yang dipilih saat membuat tema
 * hanya pernah disetel oleh PackageSeeder.
 *
 * Mengubah harga TIDAK menyentuh pesanan yang sudah ada: `orders.amount`
 * menyimpan harga saat pemesanan dan tidak pernah dibaca ulang lewat relasi,
 * jadi menaikkan harga tidak menagih ulang orang yang sudah membayar.
 *
 * Tidak ada penghapusan paket: `orders.package_id` menunjuk ke sini dan
 * laporan pendapatan per paket membacanya. Paket yang tidak dijual lagi
 * dinonaktifkan (`is_active`) — hilang dari etalase, pesanan lamanya utuh.
 */
class PackageSettingsController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());

        $package = Package::query()->create([
            ...$validated,
            'slug' => $this->uniqueSlug($validated['name']),
            'features' => $this->features($validated['features'] ?? []),
        ]);

        return redirect()
            ->route('admin.packages.index')
            ->with('success', "Paket {$package->name} dibuat.");
    }

    public function update(Request $request, Package $package): RedirectResponse
    {
        $validated = $request->validate($this->rules());

        /*
         * Slug tidak ikut berubah meski namanya berubah. Ia dipakai di URL
         * etalase (/paket) dan di form pesanan, jadi mengganti slug akan
         * mematikan setiap tautan paket yang sudah pernah dibagikan.
         */
        $package->update([
            ...$validated,
            'features' => $this->features($validated['features'] ?? []),
        ]);

        return redirect()
            ->route('admin.packages.index')
            ->with('success', "Paket {$package->name} diperbarui.");
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'price' => ['required', 'integer', 'min:0'],
            'duration_days' => ['required', 'integer', 'min:1', 'max:3650'],
            // 0 = tak terbatas (lihat Package::hasUnlimitedGuests).
            'max_guests' => ['required', 'integer', 'min:0', 'max:100000'],
            'max_photos' => ['required', 'integer', 'min:1', 'max:200'],
            'max_revisions' => ['required', 'integer', 'min:0', 'max:50'],
            'theme_tier' => ['required', Rule::enum(ThemeTier::class)],
            'features' => ['sometimes', 'array'],
            'features.*' => ['boolean'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
        ];
    }

    /**
     * Susun jsonb fitur dari daftar kunci yang dikenal, bukan dari apa pun
     * yang dikirim form.
     *
     * Kunci asing tidak akan pernah terbaca oleh Package::hasFeature, tapi ia
     * tetap tampil di halaman harga lewat Public\PackageController::features()
     * — jadi salah ketik akan menjual fitur yang tidak ada.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, bool>
     */
    private function features(array $input): array
    {
        return collect(Package::FEATURE_KEYS)
            ->mapWithKeys(fn (string $key): array => [
                $key => (bool) ($input[$key] ?? false),
            ])
            ->all();
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $n = 2;

        while (Package::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$n;
            $n++;
        }

        return $slug;
    }
}
