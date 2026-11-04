@extends('layouts.admin')

@section('title', 'Değerlendirme Düzenle - UTSO')
@section('header', 'Ön Değerlendirmeyi Güncelle')

@section('content')
<div class="row row-cards justify-content-center">
    <div class="col-lg-10">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Ön Değerlendirme Formu</h3>
            </div>
            <form action="{{ route('admin.evaluations.update', $evaluation->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="card-body">
                    @if($errors->any())
                        <div class="alert alert-danger">{{ $errors->first() }}</div>
                    @endif
                    @include('admin.evaluations._form')
                </div>
                <div class="card-footer text-end">
                    <a href="{{ route('admin.evaluations.index') }}" class="btn btn-link">İptal</a>
                    <button type="submit" class="btn btn-primary">Değişiklikleri Kaydet</button>
                </div>
            </form>
        </div>

        @include('admin.evaluations._ai')
    </div>
</div>
@endsection