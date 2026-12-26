@php
    $dresscode = $ctx->setting('dresscode', []);
    $note = is_array($dresscode) ? ($dresscode['note'] ?? null) : $dresscode;
@endphp

<section id="{{ $ctx->anchor('dresscode') }}" class="uk-section uk-dresscode uk-dresscode--text">
    <h2 class="uk-section__title uk-reveal">{{ __('invitation.dresscode.title') }}</h2>
    <p class="uk-dresscode__note uk-reveal">{{ $note }}</p>
</section>
