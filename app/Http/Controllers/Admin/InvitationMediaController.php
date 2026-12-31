<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\MediaCollection;
use App\Enums\MediaType;
use App\Http\Controllers\Controller;
use App\Jobs\GenerateOgImage;
use App\Jobs\ProcessInvitationMedia;
use App\Models\Invitation;
use App\Models\InvitationMedia;
use App\Services\Media\Crop;
use App\Services\Media\MediaDimensions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class InvitationMediaController extends Controller
{
    public function store(Request $request, Invitation $invitation): RedirectResponse
    {
        $this->authorize('update', $invitation);

        $validated = $request->validate([
            'collection' => ['required', Rule::enum(MediaCollection::class)],
            'files' => ['required', 'array', 'max:20'],
            /*
             * Batas sisi menyusul batas byte: memori saat dekode mengikuti
             * jumlah piksel, dan berkas 8000x6000 yang hanya 1,9 MB lolos
             * max:12288 tanpa hambatan. Lihat MediaDimensions.
             *
             * Tanpa batas bawah, tidak seperti unggahan customer. Admin
             * memasang juga berkas yang memang kecil, seperti QRIS.
             */
            'files.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:12288', MediaDimensions::ruleMaksSaja()],
        ], [
            'files.*.mimes' => 'Jenis berkas tidak didukung. Gunakan JPG, PNG, atau WebP.',
            'files.*.max' => 'Ukuran berkas melebihi 12 MB. Perkecil dulu, lalu unggah lagi.',
            'files.*.dimensions' => MediaDimensions::PESAN_MAKS,
        ]);

        $collection = MediaCollection::from($validated['collection']);

        if ($over = $this->quotaExceeded($invitation, $collection, count($validated['files']))) {
            return back()->withErrors(['files' => $over]);
        }

        $disk = Storage::disk(config('undanganku.media_disk'));
        $next = (int) $invitation->media()->where('collection', $collection)->max('sort_order');

        foreach ($validated['files'] as $file) {
            $path = $file->store("undangan/{$invitation->id}/{$collection->value}", config('undanganku.media_disk'));

            $media = $invitation->media()->create([
                'type' => MediaType::Image,
                'collection' => $collection,
                'disk' => config('undanganku.media_disk'),
                'path' => $path,
                'variants' => [],
                'bytes' => $disk->size($path),
                'sort_order' => ++$next,
            ]);

            /*
             * Varian WebP dibuat di antrean. Sampai selesai, halaman
             * undangan menyajikan berkas aslinya — tampilannya benar,
             * hanya belum hemat.
             */
            ProcessInvitationMedia::dispatch($media->id);
        }

        // Sampul baru berarti kartu pratinjau WhatsApp harus digambar ulang.
        if ($collection === MediaCollection::Cover) {
            GenerateOgImage::dispatch($invitation->id);
        }

        return back()->with('success', 'Foto diunggah dan sedang diproses.');
    }

    /**
     * Ubah potongan foto.
     *
     * Customer yang salah membingkai fotonya tidak selalu sadar, dan tidak
     * selalu mau mengunggah ulang. Karena potongan disimpan sebagai
     * koordinat, admin bisa membetulkannya sendiri tanpa menyentuh berkas
     * aslinya dan tanpa menghubungi siapa pun.
     */
    public function update(Request $request, Invitation $invitation, InvitationMedia $media): RedirectResponse
    {
        $this->authorize('update', $invitation);
        abort_unless($media->invitation_id === $invitation->id, 404);

        $validated = $request->validate(Crop::rules('crop'));

        $media->forceFill(['crop' => Crop::from($validated['crop'] ?? null)])->save();

        // force: varian lama dibuat dari potongan lama, jadi harus dibuat ulang.
        ProcessInvitationMedia::dispatch($media->id, force: true);

        if ($media->collection === MediaCollection::Cover) {
            GenerateOgImage::dispatch($invitation->id);
        }

        return back()->with('success', 'Potongan foto diperbarui.');
    }

    public function destroy(Invitation $invitation, InvitationMedia $media): RedirectResponse
    {
        $this->authorize('update', $invitation);
        abort_unless($media->invitation_id === $invitation->id, 404);

        $disk = Storage::disk($media->disk);

        // Varian ikut dibuang; tanpa ini berkas WebP yatim menumpuk.
        foreach (array_values($media->variants ?? []) as $variant) {
            $disk->delete($variant);
        }

        $disk->delete($media->path);
        $media->delete();

        return back()->with('success', 'Foto dihapus.');
    }

    public function reorder(Request $request, Invitation $invitation): RedirectResponse
    {
        $this->authorize('update', $invitation);

        $validated = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer'],
        ]);

        foreach ($validated['ids'] as $index => $id) {
            $invitation->media()->whereKey($id)->update(['sort_order' => $index]);
        }

        return back();
    }

    /** Batas foto datang dari paket yang dibayar pelanggan. */
    private function quotaExceeded(Invitation $invitation, MediaCollection $collection, int $incoming): ?string
    {
        if (! $collection->countsTowardPhotoQuota()) {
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
}
