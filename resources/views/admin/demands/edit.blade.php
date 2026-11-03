@extends('layouts.admin')

@section('title', 'İhtiyacı Düzenle - UTSO')
@section('header', 'İhtiyaç & Talep Düzenleme')

@section('content')
<div class="row row-cards justify-content-center">
    <div class="col-lg-10">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">İhtiyaç / Talep Bilgilerini Güncelle</h3>
            </div>
            <form action="{{ route('admin.demands.update', $demand->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="card-body">
                    @if($errors->any())
                        <div class="alert alert-danger">{{ $errors->first() }}</div>
                    @endif
                    @include('admin.demands._form')
                </div>
                <div class="card-footer text-end">
                    <a href="{{ route('admin.demands.index') }}" class="btn btn-link">İptal</a>
                    <button type="submit" class="btn btn-primary">Değişiklikleri Kaydet</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection