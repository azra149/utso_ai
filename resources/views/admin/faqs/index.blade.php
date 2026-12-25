@extends('layouts.admin')

@section('title', 'SSS Yönetimi')
@section('header', 'SSS Yönetimi')

@section('content')
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

<form method="POST" action="{{ route('admin.faqs.store') }}" class="card card-body mb-3">
    @csrf
    <h3>Yeni soru</h3>
    @include('admin.faqs._alanlar', ['faq' => null])
    <div class="mt-2"><button class="btn btn-primary">Ekle</button></div>
</form>

@foreach($faqs as $faq)
    <div class="card card-body mb-2">
        <form method="POST" action="{{ route('admin.faqs.update', $faq) }}" id="f{{ $faq->id }}">
            @csrf @method('PUT')
            @include('admin.faqs._alanlar', ['faq' => $faq])
        </form>
        <div class="d-flex gap-2 mt-2">
            <button form="f{{ $faq->id }}" class="btn btn-outline-primary btn-sm">Kaydet</button>
            <form method="POST" action="{{ route('admin.faqs.destroy', $faq) }}" onsubmit="return confirm('Silinsin mi?')">
                @csrf @method('DELETE')
                <button class="btn btn-outline-danger btn-sm">Sil</button>
            </form>
        </div>
    </div>
@endforeach
@endsection
