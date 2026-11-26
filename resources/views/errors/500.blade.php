@extends('errors.layout')

@php
    // Hata sayfası kendisi hata vermesin diye her şey korumalı
    $kullanici = null;
    $anasayfa = null;
    try {
        $kullanici = auth()->user();
        if ($kullanici) {
            $anasayfa = $kullanici->hasAnyRole(['super-admin', 'yonetici', 'uzman', 'mali-idari', 'birim'])
                ? route('admin.radar.index')
                : route('uye.panel');
        }
    } catch (\Throwable $e) {
        $kullanici = null;
    }
@endphp

@section('title', 'Beklenmeyen hata')
@section('code', '500')
@section('heading', 'Bir şeyler ters gitti')

@section('message')
    İşleminiz tamamlanamadı. Hata kaydedildi; birkaç dakika sonra tekrar deneyebilirsiniz.
    Sorun sürerse Proje Departmanı yöneticisine bildirin.
@endsection

@section('actions')
    <a href="{{ url()->current() }}" class="btn btn-birincil">Yeniden dene</a>
    @if($kullanici)
        @if($anasayfa)
            <a href="{{ $anasayfa }}" class="btn btn-ikincil">Anasayfaya git</a>
        @endif
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-ikincil">Çıkış yap</button>
        </form>
    @else
        <a href="{{ route('login') }}" class="btn btn-ikincil">Giriş sayfasına git</a>
    @endif
@endsection
