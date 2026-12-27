@php
    $enabled = $ctx->invitation->rsvpEnabled() && ! $ctx->preview;
    $guest = $ctx->guest;
    $maxHeadcount = $guest?->isRegistered ? max(1, $guest->quota()) : 10;
@endphp
<section id="{{ $ctx->anchor('rsvp') }}" class="uk-section uk-rsvp">
    <h2 class="uk-section__title uk-reveal">{{ __('invitation.rsvp.title') }}</h2>

    @if (! $enabled)
        <p class="uk-rsvp__closed uk-card">
            {{ $ctx->preview ? __('invitation.preview.notice') : ($o['closed_text'] ?? __('invitation.rsvp.closed')) }}
        </p>
    @else
        <form class="uk-card uk-rsvp__form uk-reveal" data-uk-rsvp
              data-endpoint="{{ route('invitation.rsvp', ['slug' => $ctx->invitation->slug]) }}"
              data-max-headcount="{{ $maxHeadcount }}"
              @isset($o['success_text']) data-success-text="{{ $o['success_text'] }}" @endisset>

            <p class="uk-rsvp__intro">{{ __('invitation.rsvp.intro') }}</p>

            <label class="uk-field">
                <span class="uk-field__label">{{ __('invitation.rsvp.name') }}</span>
                <input class="uk-input" type="text" name="name" required maxlength="160"
                       value="{{ $guest?->isRegistered ? $guest->displayName : '' }}"
                       autocomplete="name">
            </label>

            <fieldset class="uk-field uk-rsvp__attendance">
                <legend class="uk-field__label">{{ __('invitation.rsvp.attendance') }}</legend>
                <div class="uk-choice-group">
                    @foreach (\App\Enums\Attendance::cases() as $case)
                        @continue($case === \App\Enums\Attendance::Ragu && ! ($o['allow_ragu'] ?? true))
                        <label class="uk-choice">
                            <input type="radio" name="attendance" value="{{ $case->value }}" required>
                            <span>{{ $case->label() }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            @if ($o['show_headcount'] ?? true)
                <label class="uk-field" data-uk-headcount hidden>
                    <span class="uk-field__label">{{ __('invitation.rsvp.headcount') }}</span>
                    <select class="uk-input" name="headcount">
                        @for ($i = 1; $i <= $maxHeadcount; $i++)
                            <option value="{{ $i }}">{{ $i }}</option>
                        @endfor
                    </select>
                </label>
            @endif

            @if ($o['show_message'] ?? true)
                <label class="uk-field">
                    <span class="uk-field__label">{{ __('invitation.rsvp.message') }}</span>
                    <textarea class="uk-input" name="message" rows="3" maxlength="1000"></textarea>
                </label>
            @endif

            {{-- Honeypot: disembunyikan lewat CSS, bukan type=hidden (dokumen 12 §3) --}}
            <div class="uk-honeypot" aria-hidden="true">
                <label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
            </div>

            <button type="submit" class="uk-btn uk-btn--primary uk-rsvp__submit"
                    data-update-label="{{ __('invitation.rsvp.update') }}">
                {{ __('invitation.rsvp.submit') }}
            </button>

            <p class="uk-rsvp__feedback" role="status" aria-live="polite" hidden></p>
        </form>
    @endif
</section>
