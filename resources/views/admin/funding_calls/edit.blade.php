@extends('layouts.admin')

@section('title', 'Fon / Çağrı Düzenle - UTSO')
@section('header', 'Fon & Çağrı Bilgi Kartını Güncelle')

@section('content')
<div class="row row-cards justify-content-center">
    <div class="col-lg-10">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Bilgi Kartını Düzenle</h3>
            </div>
            <form action="{{ route('admin.funding_calls.update', $fundingCall->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="card-body">
                    @if($errors->any())
                        <div class="alert alert-danger">{{ $errors->first() }}</div>
                    @endif
                    @include('admin.funding_calls._form')
                </div>
                <div class="card-footer text-end">
                    <a href="{{ route('admin.funding_calls.index') }}" class="btn btn-link">İptal</a>
                    <button type="submit" class="btn btn-primary">Değişiklikleri Kaydet</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection