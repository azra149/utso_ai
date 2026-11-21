@extends('layouts.admin')

@section('title', 'İş Paketi Düzenle - UTSO')
@section('header', 'İş Paketini Güncelle')

@section('content')
<div class="row row-cards justify-content-center">
    <div class="col-lg-10">
        <div class="card">
            <div class="card-header"><h3 class="card-title">İş Paketini Düzenle</h3></div>
            <form action="{{ route('admin.work_packages.update', $wp->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="card-body">
                    @if($errors->any())
                        <div class="alert alert-danger">{{ $errors->first() }}</div>
                    @endif
                    @include('admin.work_packages._form')
                </div>
                <div class="card-footer text-end">
                    <a href="{{ route('admin.work_packages.index') }}" class="btn btn-link">İptal</a>
                    <button type="submit" class="btn btn-primary">Değişiklikleri Kaydet</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection