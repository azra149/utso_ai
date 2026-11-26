@extends('layouts.uye')

@section('title', 'Bildirimi Düzenle - UTSO')
@section('header', 'Bildirimi düzenle')

@section('content')
@if($demand->status === 'Revizyon')
    <div class="alert alert-warning">
        Proje Departmanı bu bildirim için ek bilgi bekliyor. Bilgileri güncelleyip kaydettiğinizde bildiriminiz yeniden incelenir.
    </div>
@endif

<div class="card">
    <form method="POST" action="{{ route('uye.ihtiyac.update', $demand) }}">
        @csrf
        @method('PUT')
        <div class="card-body">
            @include('uye.ihtiyac._form', ['demand' => $demand, 'firma' => $firma])
        </div>
        <div class="card-footer text-end">
            <a href="{{ route('uye.ihtiyac.index') }}" class="btn btn-link">Vazgeç</a>
            <button type="submit" class="btn btn-primary">Kaydet</button>
        </div>
    </form>
</div>
@endsection
