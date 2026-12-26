@extends('invitation.states.layout', ['title' => 'Undangan tidak ditemukan'])

@section('body')
    <h1>Undangan tidak ditemukan</h1>
    <p>
        Alamat yang Anda buka tidak terdaftar. Periksa kembali tautannya,
        atau hubungi pengirim undangan.
    </p>
    <div class="actions">
        <a class="btn btn-primary" href="{{ url('/') }}">Beranda {{ config('app.name') }}</a>
    </div>
@endsection
