@extends('portal.states.layout')
@section('title', 'Tautan Dinonaktifkan')
@section('heading', 'Tautan ini sudah dinonaktifkan')
@section('body')
    <p>Kemungkinan kami sudah mengirimkan tautan penggantinya. Cek pesan
    WhatsApp terakhir dari kami, atau hubungi kami untuk tautan baru.</p>
@endsection
@section('action')
    <a href="{{ $whatsapp }}"
       class="inline-flex min-h-11 items-center rounded-md bg-brand-800 px-5 text-white hover:bg-brand-900"
       target="_blank" rel="noopener">Hubungi Kami</a>
@endsection
