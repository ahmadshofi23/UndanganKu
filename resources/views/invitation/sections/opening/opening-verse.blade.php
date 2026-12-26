@php
    $presets = [
        'qs_arrum_21' => [
            'text' => 'Dan di antara tanda-tanda kekuasaan-Nya ialah Dia menciptakan untukmu pasangan hidup dari jenismu sendiri supaya kamu mendapat ketenangan hati dan dijadikan-Nya kasih sayang di antara kamu.',
            'source' => 'QS. Ar-Rum: 21',
        ],
        'qs_adzariyat_49' => [
            'text' => 'Dan segala sesuatu Kami ciptakan berpasang-pasangan supaya kamu mengingat kebesaran Allah.',
            'source' => 'QS. Adz-Dzariyat: 49',
        ],
    ];
    $preset = $presets[$o['preset'] ?? 'custom'] ?? null;
    $text = $ctx->setting('opening_text') ?? $preset['text'] ?? null;
    $source = $ctx->setting('opening_source') ?? $preset['source'] ?? null;
@endphp
@if ($text)
    <section id="{{ $ctx->anchor('opening') }}" class="uk-section uk-opening">
        <div class="uk-reveal">
            <p class="uk-opening__text {{ ($o['italic'] ?? false) ? 'is-italic' : '' }}">{{ $text }}</p>
            @if ($source && ($o['show_source'] ?? true))
                <p class="uk-opening__source">— {{ $source }}</p>
            @endif
        </div>
    </section>
@endif
