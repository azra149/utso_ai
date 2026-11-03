@extends('errors.layout')

@section('title', 'Sayfa bulunamadı')
@section('code', '404')
@section('heading', 'Sayfa bulunamadı')
@section('message', 'Aradığınız sayfa taşınmış, silinmiş veya adres yanlış yazılmış olabilir.')

@section('actions')
    <a href="{{ url('/') }}" class="btn btn-birincil">Anasayfaya dön</a>
@endsection