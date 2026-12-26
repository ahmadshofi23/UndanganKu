{{-- Nomor rekening TIDAK dirender di HTML awal; diambil saat modal dibuka
     (dokumen 12 §6). --}}
<section id="{{ $ctx->anchor('gift') }}" class="uk-section uk-gift" data-uk-gift
         data-endpoint="{{ route('invitation.gifts', ['slug' => $ctx->invitation->slug]) }}">

    <h2 class="uk-section__title uk-reveal">{{ __('invitation.gift.title') }}</h2>
    <p class="uk-gift__intro uk-reveal">{{ $o['intro_text'] ?? __('invitation.gift.intro') }}</p>

    <button type="button" class="uk-btn uk-btn--primary uk-gift__trigger" data-uk-gift-open>
        {{ $o['trigger_label'] ?? __('invitation.gift.trigger') }}
    </button>

    <dialog class="uk-modal uk-gift__modal" data-uk-gift-dialog aria-label="{{ __('invitation.gift.title') }}">
        <div class="uk-modal__head">
            <h3 class="uk-modal__title">{{ __('invitation.gift.title') }}</h3>
            <button type="button" class="uk-modal__close" data-uk-gift-close
                    aria-label="{{ __('invitation.gift.close') }}">&times;</button>
        </div>
        <div class="uk-modal__body" data-uk-gift-body>
            <p class="uk-modal__loading">…</p>
        </div>
    </dialog>
</section>
