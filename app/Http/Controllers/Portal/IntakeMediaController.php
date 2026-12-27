<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Enums\MediaCollection;
use App\Enums\MediaType;
use App\Http\Controllers\Controller;
use App\Jobs\GenerateOgImage;
use App\Jobs\ProcessInvitationMedia;
use App\Models\Invitation;
use App\Models\InvitationLink;
use App\Models\InvitationMedia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class IntakeMediaController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $invitation = $this->invitation($request);

        $validated = $request->validate([
            'collection' => ['required', Rule::in([
                MediaCollection::Cover->value,
                MediaCollection::Gallery->value,
                MediaCollection::Qris->value,
            ])],
            'files' => ['required', 'array', 'max:20'],
            'files.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:10240', 'dimensions:min_width=800'],
            // Sejajar dengan files: crop.3 adalah potongan untuk files.3.
            'crop' => ['nullable', 'array'],
            'crop.*' => ['nullable', 'array'],
            'crop.*.x' => ['required_with:crop.*', 'numeric', 'between:0,1'],
            'crop.*.y' => ['required_with:crop.*', 'numeric', 'between:0,1'],
            'crop.*.w' => ['required_with:crop.*', 'numeric', 'between:0.05,1'],
            'crop.*.h' => ['required_with:crop.*', 'numeric', 'between:0.05,1'],
        ], [
            'files.*.mimes' => 'Gunakan foto JPG, PNG, atau WebP.',
            'files.*.max' => 'Ukuran foto melebihi 10 MB. Perkecil dulu, lalu unggah lagi.',
            'files.*.dimensions' => 'Foto terlalu kecil. Sisi terpendek minimal 800 piksel agar tidak pecah.',
        ]);

        $collection = MediaCollection::from($validated['collection']);

        if ($over = $this->quotaExceeded($invitation, $collection, count($validated['files']))) {
            return back()->withErrors(['files' => $over]);
        }

        $disk = config('undanganku.media_disk');
        $next = (int) $invitation->media()->where('collection', $collection)->max('sort_order');

        foreach ($validated['files'] as $i => $file) {
            // Sampul hanya satu; unggahan baru menggantikan yang lama supaya
            // customer tidak bingung mana yang dipakai.
            if ($collection === MediaCollection::Cover) {
                $this->clear($invitation, $collection);
            }

            $path = $file->store("undangan/{$invitation->id}/{$collection->value}", $disk);

            $media = $invitation->media()->create([
                'type' => MediaType::Image,
                'collection' => $collection,
                'disk' => $disk,
                'path' => $path,
                'variants' => [],
                'crop' => $this->potongan($validated['crop'][$i] ?? null),
                'bytes' => Storage::disk($disk)->size($path),
                'sort_order' => ++$next,
            ]);

            ProcessInvitationMedia::dispatch($media->id);
        }

        if ($collection === MediaCollection::Cover) {
            GenerateOgImage::dispatch($invitation->id);
        }

        return back()->with('success', 'Foto terunggah.');
    }

    /**
     * Ubah potongan foto yang sudah diunggah.
     *
     * Inilah alasan potongan disimpan sebagai koordinat: membetulkannya
     * tidak menyentuh berkas aslinya sama sekali, jadi customer tidak perlu
     * mengunggah ulang foto 6 MB lewat data seluler hanya karena bingkainya
     * meleset sedikit.
     */
    public function update(Request $request, string $token, InvitationMedia $media): RedirectResponse
    {
        $invitation = $this->invitation($request);

        abort_unless($media->invitation_id === $invitation->id, 404);

        $validated = $request->validate([
            'crop' => ['nullable', 'array'],
            'crop.x' => ['required_with:crop', 'numeric', 'between:0,1'],
            'crop.y' => ['required_with:crop', 'numeric', 'between:0,1'],
            'crop.w' => ['required_with:crop', 'numeric', 'between:0.05,1'],
            'crop.h' => ['required_with:crop', 'numeric', 'between:0.05,1'],
        ]);

        $media->forceFill(['crop' => $this->potongan($validated['crop'] ?? null)])->save();

        // force: varian lama dibuat dari potongan lama, jadi harus dibuat ulang.
        ProcessInvitationMedia::dispatch($media->id, force: true);

        if ($media->collection === MediaCollection::Cover) {
            GenerateOgImage::dispatch($invitation->id);
        }

        return back()->with('success', 'Potongan foto diperbarui.');
    }

    /**
     * @param  array<string, mixed>|null  $raw
     * @return array{x: float, y: float, w: float, h: float}|null
     */
    private function potongan(?array $raw): ?array
    {
        if ($raw === null) {
            return null;
        }

        return [
            'x' => (float) $raw['x'],
            'y' => (float) $raw['y'],
            'w' => (float) $raw['w'],
            'h' => (float) $raw['h'],
        ];
    }

    public function destroy(Request $request, string $token, InvitationMedia $media): RedirectResponse
    {
        $invitation = $this->invitation($request);

        abort_unless($media->invitation_id === $invitation->id, 404);

        $this->delete($media);

        return back()->with('success', 'Foto dihapus.');
    }

    private function clear(Invitation $invitation, MediaCollection $collection): void
    {
        $invitation->media()->where('collection', $collection)->get()
            ->each(fn (InvitationMedia $media) => $this->delete($media));
    }

    private function delete(InvitationMedia $media): void
    {
        $disk = Storage::disk($media->disk);

        foreach (array_values($media->variants ?? []) as $variant) {
            $disk->delete($variant);
        }

        $disk->delete($media->path);
        $media->delete();
    }

    private function quotaExceeded(Invitation $invitation, MediaCollection $collection, int $incoming): ?string
    {
        if ($collection !== MediaCollection::Gallery) {
            return null;
        }

        $package = $invitation->order?->package;

        if ($package === null) {
            return null;
        }

        $current = $invitation->media()->where('collection', $collection)->count();
        $left = $package->max_photos - $current;

        return $current + $incoming > $package->max_photos
            ? "Paket {$package->name} memuat maksimal {$package->max_photos} foto galeri. Sisa jatah Anda {$left} foto."
            : null;
    }

    private function invitation(Request $request): Invitation
    {
        /** @var InvitationLink $link */
        $link = $request->attributes->get('magicLink');

        return $link->invitation;
    }
}
