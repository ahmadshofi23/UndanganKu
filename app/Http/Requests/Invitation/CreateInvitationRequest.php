<?php

declare(strict_types=1);

namespace App\Http\Requests\Invitation;

use App\Models\EventType;
use App\Models\Invitation;
use App\Models\Theme;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateInvitationRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'event_type_id' => ['required', Rule::exists(EventType::class, 'id')],
            'theme_id' => ['required', Rule::exists(Theme::class, 'id')],

            /*
             * Alamat dibandingkan tanpa peduli huruf besar-kecil, sama
             * seperti indeks unik di basis data: tanpa ini "Dewi-Fajar"
             * lolos validasi lalu ditolak PostgreSQL.
             *
             * Undangan terhapus ikut dihitung — slug-nya masih memegang
             * tempat sampai retensi 30 hari membuangnya.
             */
            'slug' => [
                'required', 'string', 'min:3', 'max:60',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $dipakai = Invitation::withTrashed()
                        ->whereRaw('lower(slug) = ?', [$value])
                        ->exists();

                    if ($dipakai) {
                        $fail('Alamat ini sudah dipakai undangan lain.');
                    }
                },
            ],
            'title' => ['nullable', 'string', 'max:160'],
            'party_a_nickname' => ['nullable', 'string', 'max:40'],
            'party_b_nickname' => ['nullable', 'string', 'max:40'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => mb_strtolower(trim((string) $this->input('slug', ''))),
        ]);
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'slug.regex' => 'Alamat hanya boleh huruf, angka, dan tanda hubung.',
        ];
    }
}
