<?php

declare(strict_types=1);

namespace App\Services\Portal;

use App\Enums\GiftType;
use App\Enums\IntakeStep;
use App\Enums\PersonRole;
use Illuminate\Validation\Rule;

/**
 * Aturan validasi per langkah, dalam dua ketatan.
 *
 * Longgar dipakai saat autosave: hanya tipe dan panjang yang dicek, field
 * wajib boleh kosong. Ketat dipakai saat submit. Pemisahan ini yang membuat
 * customer bisa mengisi bertahap tanpa terblokir di tengah jalan
 * (dokumen 08 §3).
 */
class IntakeRules
{
    /** @return array<string, array<int, mixed>> */
    public function for(IntakeStep $step, bool $strict): array
    {
        $rules = match ($step) {
            IntakeStep::Persons => $this->persons(),
            IntakeStep::Events => $this->events(),
            IntakeStep::Gallery => [],
            IntakeStep::Story => $this->story(),
            IntakeStep::Gift => $this->gift(),
            IntakeStep::Music => $this->music(),
            IntakeStep::Guests => [],
            IntakeStep::Settings => $this->settings(),
        };

        return $strict ? $rules : $this->relax($rules);
    }

    /**
     * Buang `required` dan izinkan nilai kosong.
     *
     * `required` diganti `nullable`, bukan dibuang begitu saja: tanpa
     * `nullable`, aturan seperti `string` tetap menolak null.
     *
     * @param  array<string, array<int, mixed>>  $rules
     * @return array<string, array<int, mixed>>
     */
    private function relax(array $rules): array
    {
        $relaxed = [];

        foreach ($rules as $field => $set) {
            $set = array_values(array_filter(
                $set,
                fn ($rule) => ! is_string($rule)
                    || ! in_array($rule, ['required', 'filled'], strict: true)
                    && ! str_starts_with($rule, 'required_')
                    && ! str_starts_with($rule, 'min:'),
            ));

            // Aturan array tidak boleh jadi nullable: payload-nya tetap array,
            // hanya isinya yang boleh kosong.
            $relaxed[$field] = in_array('array', $set, strict: true)
                ? $set
                : [...$set, 'nullable'];
        }

        return $relaxed;
    }

    /** @return array<string, array<int, mixed>> */
    private function persons(): array
    {
        return [
            'persons' => ['required', 'array', 'size:2'],
            'persons.*.role' => ['required', Rule::enum(PersonRole::class)],
            'persons.*.full_name' => ['required', 'string', 'max:160'],
            'persons.*.nickname' => ['required', 'string', 'max:60'],
            'persons.*.title_prefix' => ['string', 'max:40'],
            'persons.*.title_suffix' => ['string', 'max:60'],
            // Teks bebas, bukan angka: "Putri pertama dari dua bersaudara".
            'persons.*.child_order' => ['string', 'max:60'],
            'persons.*.father_name' => ['string', 'max:160'],
            'persons.*.mother_name' => ['string', 'max:160'],
            'persons.*.instagram' => ['string', 'max:60'],
            'persons.*.bio' => ['string', 'max:600'],
        ];
    }

    /** @return array<string, array<int, mixed>> */
    private function events(): array
    {
        return [
            'events' => ['required', 'array', 'min:1', 'max:6'],
            'events.*.key' => ['required', 'string', 'max:30'],
            'events.*.name' => ['required', 'string', 'max:80'],
            'events.*.is_primary' => ['boolean'],
            'events.*.starts_at' => ['required', 'date'],
            'events.*.ends_at' => ['date'],
            'events.*.timezone' => ['required', 'timezone'],
            'events.*.venue_name' => ['required', 'string', 'max:160'],
            'events.*.address' => ['string', 'max:500'],
            'events.*.maps_url' => ['url', 'max:500'],
            'events.*.note' => ['string', 'max:500'],
        ];
    }

    /** @return array<string, array<int, mixed>> */
    private function story(): array
    {
        return [
            'stories' => ['array', 'max:12'],
            'stories.*.date_label' => ['string', 'max:60'],
            'stories.*.title' => ['required', 'string', 'max:120'],
            'stories.*.body' => ['string', 'max:1000'],
        ];
    }

    /** @return array<string, array<int, mixed>> */
    private function gift(): array
    {
        return [
            'gifts' => ['array', 'max:6'],
            'gifts.*.type' => ['required', Rule::enum(GiftType::class)],
            'gifts.*.provider' => ['string', 'max:60'],
            'gifts.*.account_number' => ['string', 'max:60'],
            'gifts.*.account_name' => ['string', 'max:120'],
            'gifts.*.address' => ['string', 'max:500'],
            'gifts.*.note' => ['string', 'max:200'],
        ];
    }

    /** @return array<string, array<int, mixed>> */
    private function music(): array
    {
        return [
            'music_media_id' => ['integer'],
            'music_autoplay' => ['boolean'],
        ];
    }

    /** @return array<string, array<int, mixed>> */
    private function settings(): array
    {
        return [
            'locale' => ['string', 'in:id,en'],
            'rsvp_enabled' => ['boolean'],
            'moderate_wishes' => ['boolean'],
            'show_name_disclaimer' => ['boolean'],
            'quote' => ['string', 'max:600'],
            'quote_source' => ['string', 'max:120'],
        ];
    }
}
