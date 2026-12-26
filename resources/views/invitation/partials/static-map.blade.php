@php
    /** @var \App\Models\InvitationEvent $event */
    // Dimensi diambil dari config agar tetap sinkron dengan gambar yang
    // benar-benar diunduh — salah tulis di sini langsung jadi CLS.
    [$mapWidth, $mapHeight] = config('undanganku.maps.size', [640, 320]);
    $mapStyle = $o['map_style'] ?? 'static_image';
@endphp
@if ($mapStyle === 'static_image' && $event->static_map_path)
    {{-- Gambar statis + tautan, bukan iframe embed (dokumen 02 §Keputusan teknis). --}}
    <a class="uk-events__map" rel="noopener" target="_blank" href="{{ $event->mapsUrl() }}">
        <img src="{{ \Illuminate\Support\Facades\Storage::disk(config('undanganku.media_disk'))->url($event->static_map_path) }}"
             alt="Peta lokasi {{ $event->venue_name }}"
             width="{{ $mapWidth }}" height="{{ $mapHeight }}"
             loading="lazy" decoding="async">
    </a>
@endif
