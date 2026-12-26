@php
    $dresscode = $ctx->setting('dresscode', []);
    $colors = is_array($dresscode) ? ($dresscode['colors'] ?? []) : [];
    $note = is_array($dresscode) ? ($dresscode['note'] ?? null) : $dresscode;
@endphp

<section id="{{ $ctx->anchor('dresscode') }}" class="uk-section uk-dresscode">
    <h2 class="uk-section__title uk-reveal">{{ __('invitation.dresscode.title') }}</h2>

    @if (($o['show_swatches'] ?? true) && is_array($colors) && $colors !== [])
        {{-- Nama warnanya ikut ditulis, bukan hanya kotaknya: tamu dengan buta
             warna tidak bisa membedakan sage dari khaki dari kotak saja. --}}
        <ul class="uk-dresscode__swatches">
            @foreach ($colors as $color)
                @php
                    $hex = is_array($color) ? ($color['hex'] ?? null) : $color;
                    $label = is_array($color) ? ($color['name'] ?? null) : null;
                @endphp
                @if (filled($hex))
                    <li class="uk-dresscode__swatch">
                        <span class="uk-dresscode__chip" style="background-color: {{ $hex }}"
                              aria-hidden="true"></span>
                        <span class="uk-dresscode__name">{{ $label ?? $hex }}</span>
                    </li>
                @endif
            @endforeach
        </ul>
    @endif

    @if (filled($note))
        <p class="uk-dresscode__note uk-reveal">{{ $note }}</p>
    @endif
</section>
