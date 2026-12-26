@php
    $primary = $ctx->primaryEvent;
    $start = $primary->starts_at->toIso8601String();
    $end = $primary->effectiveEnd()->toIso8601String();
@endphp
<section id="{{ $ctx->anchor('countdown') }}" class="uk-section uk-countdown"
         data-uk-countdown
         data-start="{{ $start }}"
         data-end="{{ $end }}">

    <div class="uk-reveal">
        {{-- Tiga keadaan: menuju acara, sedang berlangsung, telah selesai --}}
        <div class="uk-countdown__boxes" data-state="upcoming">
            @foreach (['days' => 'days', 'hours' => 'hours', 'minutes' => 'minutes', 'seconds' => 'seconds'] as $unit)
                <div class="uk-countdown__box">
                    <span class="uk-countdown__value" data-unit="{{ $unit }}">--</span>
                    <span class="uk-countdown__label">{{ __("invitation.countdown.$unit") }}</span>
                </div>
            @endforeach
        </div>

        <p class="uk-countdown__message" data-state="ongoing" hidden>
            {{ $o['ongoing_text'] ?? __('invitation.countdown.ongoing') }}
        </p>
        <p class="uk-countdown__message" data-state="finished" hidden>
            {{ $o['finished_text'] ?? __('invitation.countdown.finished') }}
        </p>

        @if (($o['show_calendar_button'] ?? true) && $primary)
            <a class="uk-btn uk-btn--ghost uk-countdown__cal" rel="noopener" target="_blank"
               href="{{ route('invitation.calendar', ['slug' => $ctx->invitation->slug, 'event' => $primary->id]) }}">
                {{ __('invitation.countdown.add_to_calendar') }}
            </a>
        @endif
    </div>
</section>
