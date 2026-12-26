@php
    $icons = [
        'cover' => 'M3 10.5 12 3l9 7.5V21H3z',
        'profile' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-8 9a8 8 0 0 1 16 0',
        'events' => 'M7 3v3m10-3v3M3.5 9h17M4 6h16v15H4z',
        'rsvp' => 'M4 5h16v12H7l-3 3z',
        'gallery' => 'M4 5h16v14H4zM8 11l3 3 2-2 3 4',
        'story' => 'M12 21s-7-4.6-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 11c0 5.4-7 10-7 10Z',
        'gift' => 'M4 10h16v10H4zM2 7h20v3H2zM12 7v13M12 7S9 3 7 5s5 2 5 2Zm0 0s3-4 5-2-5 2-5 2Z',
        'wishes' => 'M4 5h16v11H9l-5 4z',
    ];
    $items = collect($o['items'] ?? [])
        ->filter(fn (string $key) => $ctx->hasSection($key))
        ->take(5);
@endphp
@if ($items->isNotEmpty())
    <nav class="uk-bottomnav uk-bottomnav--{{ $o['position'] ?? 'bottom' }}" data-uk-bottomnav
         aria-label="Navigasi undangan">
        @foreach ($items as $key)
            <a class="uk-bottomnav__item" href="#{{ $ctx->anchor($key) }}" data-target="{{ $ctx->anchor($key) }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"
                     stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="{{ $icons[$key] ?? $icons['cover'] }}"/>
                </svg>
                @if ($o['show_labels'] ?? true)
                    <span>{{ __("invitation.nav.$key") }}</span>
                @endif
            </a>
        @endforeach
    </nav>
@endif
