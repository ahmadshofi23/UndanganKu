<?php

declare(strict_types=1);

use App\Enums\MediaCollection;
use App\Models\Invitation;
use App\Services\Invitation\RenderContextFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

/*
 * Section musik butuh dua hal yang disimpan di tempat berbeda: baris media
 * (dibaca blade lewat $ctx->music) dan settings.music.media_id (dinilai
 * ThemeResolver sebagai `requires`). Mengisi salah satu saja gagal dengan
 * diam — tanpa error, section cuma tidak muncul. Itu yang terjadi pada demo
 * selama ini, jadi kedua cabangnya dikunci di sini.
 */

it('melewati musik demo saat berkasnya belum ditaruh', function (): void {
    Storage::fake('public');

    $this->seed();

    $invitation = Invitation::where('slug', 'sage-arch')->firstOrFail();

    expect($invitation->media()->where('collection', MediaCollection::Music)->exists())->toBeFalse()
        ->and(data_get($invitation->settings, 'music.media_id'))->toBeNull();
});

it('menautkan berkas musik demo ke media dan settings', function (): void {
    Storage::fake('public');
    Storage::disk('public')->put('demo/music.mp3', 'audio-palsu');

    $this->seed();

    $invitation = Invitation::where('slug', 'sage-arch')->firstOrFail();
    $music = $invitation->media()->where('collection', MediaCollection::Music)->firstOrFail();

    expect($music->path)->toBe('demo/music.mp3')
        ->and($music->bytes)->toBe(Storage::disk('public')->size('demo/music.mp3'))
        ->and(data_get($invitation->settings, 'music.media_id'))->toBe($music->id);
});

it('menampilkan section musik di undangan demo begitu berkasnya ada', function (): void {
    Storage::fake('public');
    Storage::disk('public')->put('demo/music.mp3', 'audio-palsu');

    $this->seed();

    $invitation = Invitation::where('slug', 'sage-arch')->firstOrFail();
    $context = app(RenderContextFactory::class)->make($invitation);

    expect(collect($context->floating)->pluck('key'))->toContain('music')
        ->and(collect($context->skipped)->pluck('key'))->not->toContain('music');
});
