{{-- Seperti gift-modal, nomor rekening tidak pernah ada di HTML awal: isi
     accordion baru diambil saat dibuka pertama kali (dokumen 12 §6). --}}
<section id="{{ $ctx->anchor('gift') }}" class="uk-section uk-gift uk-gift--accordion" data-uk-gift
         data-mode="accordion"
         data-endpoint="{{ route('invitation.gifts', ['slug' => $ctx->invitation->slug]) }}">

    <h2 class="uk-section__title uk-reveal">{{ __('invitation.gift.title') }}</h2>
    <p class="uk-gift__intro uk-reveal">{{ $o['intro_text'] ?? __('invitation.gift.intro') }}</p>

    <details class="uk-accordion" data-uk-gift-details>
        <summary class="uk-accordion__summary">{{ $o['trigger_label'] ?? __('invitation.gift.trigger') }}</summary>
        <div class="uk-accordion__body" data-uk-gift-body>
            <p class="uk-modal__loading">…</p>
        </div>
    </details>
</section>
