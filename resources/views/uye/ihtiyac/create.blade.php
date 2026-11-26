@extends('layouts.uye')

@section('title', 'Yeni Bildirim - UTSO')
@section('header', 'İhtiyaç / Problem Bildir')

@section('content')
<div class="card">
    <form method="POST" action="{{ route('uye.ihtiyac.store') }}">
        @csrf
        <div class="card-body">
            @include('uye.ihtiyac._form', ['demand' => null, 'firma' => ''])
        </div>
        <div class="card-footer text-end">
            <a href="{{ route('uye.panel') }}" class="btn btn-link">Vazgeç</a>
            <button type="submit" class="btn btn-primary">Bildirimi gönder</button>
        </div>
    </form>
</div>
@endsection
