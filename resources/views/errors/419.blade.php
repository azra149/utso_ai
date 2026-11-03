@extends('errors.layout')

@section('title', 'Oturum süresi doldu')
@section('code', '419')
@section('heading', 'Oturumunuzun süresi doldu')
@section('message', 'Sayfa uzun süre açık kaldığı için güvenlik nedeniyle işlem iptal edildi. Lütfen sayfayı yenileyip tekrar deneyin.')

@section('actions')
    <a href="{{ url('/') }}" class="btn btn-birincil">Tekrar dene</a>
@endsection