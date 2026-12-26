<?php

declare(strict_types=1);

namespace App\Http\Requests\Invitation;

use App\Enums\Attendance;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRsvpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:160'],
            'attendance' => ['required', Rule::enum(Attendance::class)],
            'headcount' => ['nullable', 'integer', 'min:1', 'max:20'],
            'message' => ['nullable', 'string', 'max:1000'],
            'guest_token' => ['nullable', 'string', 'size:10', 'alpha_num'],
            // Honeypot: harus kosong
            'website' => ['nullable', 'prohibited'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama wajib diisi.',
            'name.min' => 'Nama terlalu pendek.',
            'attendance.required' => 'Pilih salah satu konfirmasi kehadiran.',
            'headcount.max' => 'Jumlah tamu melebihi batas.',
            'message.max' => 'Ucapan maksimal 1000 karakter.',
            'website.prohibited' => 'Permintaan ditolak.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name'),
            'message' => is_string($this->input('message')) ? trim($this->input('message')) : null,
        ]);
    }
}
