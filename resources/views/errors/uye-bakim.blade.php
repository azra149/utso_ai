@extends('errors.layout')

@section('title', 'Sistem güncelleniyor')
@section('code', '503')
@section('heading', 'Sistem kısa süreliğine güncelleniyor')

@section('message')
    Üye paneli şu an hazırlanamıyor. Lütfen birkaç dakika sonra tekrar deneyin.
    Sorun sürerse Proje Departmanı yöneticisine "veritabanı güncellemesi bekleniyor" diye bildirin.
@endsection

@section('actions')
    <a href="{{ url()->current() }}" class="btn btn-birincil">Yeniden dene</a>
    @auth
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-ikincil">Çıkış yap</button>
        </form>
    @endauth
@endsection
