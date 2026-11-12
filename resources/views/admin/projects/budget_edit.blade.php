@extends('layouts.admin')

@section('title', 'Bütçe Kalemi Düzenle - UTSO')
@section('header', 'Bütçe Kalemini Düzenle')

@section('content')
@if($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<div class="card mb-3">
    <div class="card-header"><h3 class="card-title">{{ $project->title }}</h3></div>
    <form method="POST" action="{{ route('admin.budget.update', $item->id) }}">
        @csrf
        @method('PUT')
        <div class="card-body">
            @include('admin.projects._budget_item_form', ['item' => $item])
        </div>
        <div class="card-footer text-end">
            <a href="{{ route('admin.projects.budget', $project->id) }}" class="btn btn-link">Vazgeç</a>
            <button type="submit" class="btn btn-primary">Kaydet</button>
        </div>
    </form>
</div>
@endsection