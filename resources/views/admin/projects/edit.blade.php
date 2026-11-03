@extends('layouts.admin')

@section('title', 'Proje Düzenle - UTSO')
@section('header', 'Proje Bilgilerini Güncelle')

@section('content')
<div class="row row-cards justify-content-center">
    <div class="col-lg-10">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Projeyi Düzenle</h3>
            </div>
            <form action="{{ route('admin.projects.update', $project->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="card-body">
                    @if($errors->any())
                        <div class="alert alert-danger">{{ $errors->first() }}</div>
                    @endif
                    @include('admin.projects._form')
                </div>
                <div class="card-footer text-end">
                    <a href="{{ route('admin.projects.index') }}" class="btn btn-link">İptal</a>
                    <button type="submit" class="btn btn-primary">Değişiklikleri Kaydet</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection