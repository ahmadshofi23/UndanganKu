@php
    /** @var \App\Models\InvitationMedia|null $media */
    $srcset = $media?->srcset();
    $priority = $priority ?? false;
@endphp
@if ($media)
    <img
        src="{{ $media->variantUrl($width ?? 800) }}"
        @if ($srcset) srcset="{{ $srcset }}" sizes="{{ $sizes ?? '(max-width:480px) 100vw, 480px' }}" @endif
        alt="{{ $alt ?? $media->altText() }}"
        @if ($media->width) width="{{ $media->width }}" @endif
        @if ($media->height) height="{{ $media->height }}" @endif
        loading="{{ $priority ? 'eager' : 'lazy' }}"
        decoding="{{ $priority ? 'sync' : 'async' }}"
        @if ($priority) fetchpriority="high" @endif
        class="{{ $class ?? '' }}"
    >
@endif
