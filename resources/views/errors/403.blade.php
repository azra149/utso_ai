@extends('errors.layout')

@php
    $kullanici = auth()->user();
    $rolsuz = $kullanici && ! $kullanici->hasAnyRole(['super-admin', 'yonetici', 'uzman', 'mali-idari', 'birim']);
@endphp

@section('title', 'Erişim yetkisi yok')
@section('code', '403')
@section('heading', $rolsuz ? 'Hesabınız henüz onaylanmadı' : 'Bu işlem için yetkiniz yok')

@section('message')
    @if($rolsuz)
        Hesabınıza henüz bir rol tanımlanmadı. Yönetici hesabınızı onayladığında sisteme giriş yapabilirsiniz.
    @else
        Bu sayfayı görüntülemek veya bu işlemi yapmak için rolünüzün yetkisi yok.
        Yetki gerektiğini düşünüyorsanız Proje Departmanı yöneticisiyle iletişime geçin.
    @endif
@endsection

@section('actions')
    @if($kullanici)
        @unless($rolsuz)
            <a href="{{ url()->previous() }}" class="btn btn-ikincil">Geri dön</a>
            <a href="{{ route('admin.radar.index') }}" class="btn btn-birincil">Anasayfaya git</a>
        @endunless
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn {{ $rolsuz ? 'btn-birincil' : 'btn-ikincil' }}">Çıkış yap</button>
        </form>
    @else
        <a href="{{ route('login') }}" class="btn btn-birincil">Giriş sayfasına git</a>
    @endif
@endsection