<?php

declare(strict_types=1);

namespace App\Http\Requests\Order;

use App\Models\EventType;
use App\Models\Package;
use App\Models\Theme;
use App\Services\Order\PhoneNormalizer;
use App\Services\Order\SlugAvailability;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreOrderRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'client_name' => ['required', 'string', 'min:2', 'max:160'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email:rfc', 'max:160'],

            'event_type' => ['required', 'string', Rule::exists(EventType::class, 'key')],
            'party_a_nickname' => ['required', 'string', 'max:40'],
            'party_b_nickname' => ['required', 'string', 'max:40'],

            // Tanggal boleh perkiraan, tapi tetap harus di masa depan —
            // undangan untuk acara yang sudah lewat tidak masuk akal.
            'event_date' => ['required', 'date', 'after:today'],

            'theme_slug' => ['nullable', 'string', Rule::exists(Theme::class, 'slug')],
            'package_slug' => ['required', 'string', Rule::exists(Package::class, 'slug')],
            'requested_slug' => ['required', 'string', 'min:3', 'max:60'],
            'promo_code' => ['nullable', 'string', 'max:32'],
            'notes' => ['nullable', 'string', 'max:1000'],

            // Honeypot: kolom tersembunyi yang hanya diisi bot.
            'website' => ['prohibited'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'event_date.after' => 'Tanggal acara harus di masa depan.',
            'website.prohibited' => 'Permintaan tidak dapat diproses.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'requested_slug' => mb_strtolower(trim((string) $this->input('requested_slug', ''))),
        ]);
    }

    /** Nomor dalam bentuk 62xxx, atau null bila tidak dikenali. */
    public function normalizedPhone(): ?string
    {
        return PhoneNormalizer::normalize((string) $this->input('phone', ''));
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->normalizedPhone() === null) {
                $validator->errors()->add('phone', 'Nomor WhatsApp tidak dikenali. Contoh: 0812 3456 7890.');
            }

            $this->validateSlug($validator);
            $this->validateThemeAgainstPackage($validator);
        });
    }

    private function validateSlug(Validator $validator): void
    {
        $slug = (string) $this->input('requested_slug');

        if ($slug === '') {
            return;
        }

        $verdict = app(SlugAvailability::class)->check($slug);

        if (! $verdict->available) {
            $validator->errors()->add('requested_slug', (string) $verdict->message());
        }
    }

    /**
     * Tema exclusive tidak bisa dipesan dengan paket basic. Diperiksa di
     * server, karena pilihan di form bisa dimanipulasi.
     */
    private function validateThemeAgainstPackage(Validator $validator): void
    {
        $themeSlug = $this->input('theme_slug');
        $packageSlug = $this->input('package_slug');

        if (blank($themeSlug) || blank($packageSlug)) {
            return;
        }

        $theme = Theme::where('slug', $themeSlug)->first();
        $package = Package::where('slug', $packageSlug)->first();

        if ($theme === null || $package === null) {
            return;
        }

        if (! $package->allowsTheme($theme)) {
            $validator->errors()->add(
                'theme_slug',
                "Tema {$theme->name} membutuhkan paket yang lebih tinggi dari {$package->name}.",
            );
        }

        if (! $theme->supportsEventType((string) $this->input('event_type'))) {
            $validator->errors()->add('theme_slug', "Tema {$theme->name} tidak tersedia untuk jenis acara ini.");
        }
    }

    /**
     * Data pesanan dengan nomor sudah diseragamkan ke 62xxx, supaya
     * pencarian pelanggan berdasarkan nomor selalu cocok.
     *
     * @return array<string, mixed>
     */
    public function orderData(): array
    {
        return [
            ...$this->safe()->except('website'),
            'phone' => $this->normalizedPhone(),
        ];
    }

    /** @return array<int, string> */
    public function slugSuggestions(): array
    {
        return app(SlugAvailability::class)->suggest((string) $this->input('requested_slug'));
    }
}
