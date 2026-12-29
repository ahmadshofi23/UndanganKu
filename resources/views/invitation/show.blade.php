@php
    /** @var \App\Services\Invitation\RenderContext $ctx */
    $css = app(\App\Services\Invitation\CssTokenBuilder::class);
    $tokens = $ctx->tokens();
    $ogImage = $ctx->ogImageUrl();
    $cover = $ctx->cover;
@endphp
<!DOCTYPE html>
<html lang="{{ $ctx->locale() }}" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $ctx->invitation->title }}</title>

    {{-- Undangan memuat nama keluarga dan alamat acara: tidak layak terindeks (dokumen 12 §2) --}}
    <meta name="robots" content="noindex, nofollow">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ config('app.name') }}">
    <meta property="og:title" content="{{ $ctx->invitation->title }}">
    <meta property="og:description" content="{{ $ctx->ogDescription() }}">
    <meta property="og:url" content="{{ $ctx->canonicalUrl() }}">
    @if ($ogImage)
        <meta property="og:image" content="{{ $ogImage }}">
        <meta property="og:image:type" content="image/jpeg">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta property="og:image:alt" content="{{ $ctx->coupleLabel() }}">
    @endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $ctx->invitation->title }}">
    <meta name="twitter:description" content="{{ $ctx->ogDescription() }}">
    @if ($ogImage)
        <meta name="twitter:image" content="{{ $ogImage }}">
    @endif

    <link rel="canonical" href="{{ $ctx->canonicalUrl() }}">

    {{-- Token tema sebagai CSS custom property (dokumen 07) --}}
    <style>:root{ {!! $css->build($tokens) !!} }</style>

    {{-- CSS kritis cover: supaya sampul tampil benar sebelum stylesheet utama tiba --}}
    <style>
        html,body{margin:0;padding:0}
        body{background:var(--uk-color-bg);color:var(--uk-color-text);
             font-family:var(--uk-font-body)}
        body.is-locked{overflow:hidden;height:100dvh}
        .uk-shell{max-width:480px;margin:0 auto;position:relative;
                  background:var(--uk-color-bg);min-height:100dvh;overflow:hidden}
        .uk-cover{position:relative;height:100dvh;display:flex;align-items:center;
                  justify-content:center;text-align:center}
        [x-cloak]{display:none!important}
    </style>

    @if ($cover)
        <link rel="preload" as="image" href="{{ $cover->variantUrl(800) }}"
              @if ($cover->srcset()) imagesrcset="{{ $cover->srcset() }}" imagesizes="(max-width:480px) 100vw, 480px" @endif>
    @endif

    <noscript>
        <style>
            body.is-locked{overflow:auto;height:auto}
            body.is-locked .uk-shell > *{display:block}
            body.is-locked .uk-cover{min-height:auto}
            .uk-reveal{opacity:1;transform:none}
            .uk-gallery__item.is-hidden{display:block}
            .uk-music,.uk-cover__open{display:none}
        </style>
    </noscript>

    @vite(['resources/css/invitation.css', 'resources/js/invitation/index.js'])
</head>
<body
    class="is-locked {{ $css->bodyClasses($tokens) }}"
    data-slug="{{ $ctx->invitation->slug }}"
    data-guest-token="{{ $ctx->guest?->token() }}"
    data-preview="{{ $ctx->preview ? '1' : '0' }}"
>
@if ($ctx->preview)
    <div class="uk-preview-banner">{{ __('invitation.preview.badge') }} — {{ __('invitation.preview.notice') }}</div>
@endif

<main class="uk-shell" id="uk-shell">
    @foreach ($ctx->sections as $section)
        @include($section->view, ['ctx' => $ctx, 'o' => $section->options, 'section' => $section])
    @endforeach
</main>

@foreach ($ctx->floating as $section)
    @include($section->view, ['ctx' => $ctx, 'o' => $section->options, 'section' => $section])
@endforeach

</body>
</html>
