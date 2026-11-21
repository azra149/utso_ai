@extends('layouts.admin')

@section('title', 'Satın Alma Düzenle - UTSO')
@section('header', 'Satın Alma Kaydını Güncelle')

@section('content')
<div class="row row-cards justify-content-center">
    <div class="col-lg-10">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Kaydı Düzenle</h3></div>
            <form action="{{ route('admin.procurements.update', $procurement->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="card-body">
                    @if($errors->any())
                        <div class="alert alert-danger">{{ $errors->first() }}</div>
                    @endif
                    @include('admin.procurements._form')
                </div>
                <div class="card-footer text-end">
                    <a href="{{ route('admin.procurements.index') }}" class="btn btn-link">İptal</a>
                    <button type="submit" class="btn btn-primary">Değişiklikleri Kaydet</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection