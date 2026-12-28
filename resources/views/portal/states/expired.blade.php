@extends('portal.states.layout')
@section('title', 'Tautan Kedaluwarsa')
@section('heading', 'Masa berlaku tautan habis')
@section('body')
    <p>Tautan ini berlaku sampai
    {{ $link->expires_at->timezone(config('undanganku.timezone', 'Asia/Jakarta'))->translatedFormat('j F Y') }}.
    Data yang sudah Anda isi tetap tersimpan — kami tinggal mengirimkan
    tautan baru.</p>
@endsection
@section('action')
    <a href="{{ $whatsapp }}"
       class="inline-flex min-h-11 items-center rounded-md bg-brand-800 px-5 text-white hover:bg-brand-900"
       target="_blank" rel="noopener">Minta Tautan Baru</a>
@endsection
