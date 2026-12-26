<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Theme;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * Bentuk tema yang dipakai kartu katalog (kontrak dokumen 04 §GET /tema).
 *
 * @mixin Theme
 */
class ThemeCardResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'category' => $this->category,
            'tier' => $this->tier->value,
            'thumbnail' => $this->thumbnailUrl(),
            'demo_url' => $this->demo_slug !== null
                ? route('invitation.demo', ['demoSlug' => $this->demo_slug])
                : null,
            'event_types' => $this->event_type_keys ?? [],
            'detail_url' => route('themes.show', ['theme' => $this->slug]),
        ];
    }

    private function thumbnailUrl(): ?string
    {
        return $this->thumbnail_path !== null
            ? Storage::disk(config('undanganku.media_disk'))->url($this->thumbnail_path)
            : null;
    }
}
