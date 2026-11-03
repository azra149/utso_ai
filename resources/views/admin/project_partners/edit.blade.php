@extends('layouts.admin')

@section('title', 'Ortaklık Kaydı - UTSO')
@section('header', 'Ortaklık Kaydını Güncelle')

@section('content')
<div class="row row-cards justify-content-center">
    <div class="col-lg-10">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Proje – Ortak Kaydını Düzenle</h3>
            </div>
            <form action="{{ route('admin.project_partners.update', $projectPartner->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="card-body">
                    @if($errors->any())
                        <div class="alert alert-danger">{{ $errors->first() }}</div>
                    @endif
                    @include('admin.project_partners._form')
                </div>
                <div class="card-footer text-end">
                    <a href="{{ route('admin.partners.index', ['project_id' => $projectPartner->project_id]) }}#matris" class="btn btn-link">İptal</a>
                    <button type="submit" class="btn btn-primary">Değişiklikleri Kaydet</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection