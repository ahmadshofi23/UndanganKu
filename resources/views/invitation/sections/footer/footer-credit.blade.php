<footer class="uk-footer">
    @if ($o['show_brand'] ?? true)
        <p class="uk-footer__credit">
            {{ __('invitation.footer.credit') }}
            <a href="{{ url('/') }}" rel="noopener">{{ config('app.name') }}</a>
        </p>
    @endif
</footer>
