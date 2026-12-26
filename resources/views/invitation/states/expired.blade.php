@extends('invitation.states.layout', ['title' => 'Masa aktif undangan telah berakhir'])

@section('body')
    <h1>Masa aktif undangan ini telah berakhir</h1>
    <p>
        @if (! empty($invitation))
            Undangan <strong>{{ $invitation->title }}</strong> sudah tidak dapat diakses.
        @else
            Undangan ini sudah tidak dapat diakses.
        @endif
        Bila Anda pemiliknya, hubungi kami untuk perpanjangan.
    </p>
    <div class="actions">
        @if (config('undanganku.whatsapp_admin'))
            <a class="btn btn-primary" rel="noopener"
               href="https://wa.me/{{ config('undanganku.whatsapp_admin') }}">Hubungi via WhatsApp</a>
        @endif
        <a class="btn" href="{{ url('/') }}">Beranda</a>
    </div>
@endsection
