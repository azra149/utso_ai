@extends('layouts.admin')

@section('title', 'Dokümanı Düzenle - UTSO')
@section('header', 'Kurumsal Hafıza Kaydını Güncelle')

@section('content')
<div class="row row-cards justify-content-center">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Doküman Bilgilerini Düzenle</h3>
            </div>
            <form action="{{ route('admin.knowledge.update', $knowledge->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label required">Doküman / Başlık Adı</label>
                        <input type="text" class="form-control" name="title" value="{{ $knowledge->title }}" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label required">Kategori</label>
                        <select name="category" class="form-select" required>
                            <option value="Stratejik Plan" {{ $knowledge->category == 'Stratejik Plan' ? 'selected' : '' }}>Stratejik Plan</option>
                            <option value="Mevzuat & Rehber" {{ $knowledge->category == 'Mevzuat & Rehber' ? 'selected' : '' }}>Mevzuat & Rehber</option>
                            <option value="Toplantı Notu" {{ $knowledge->category == 'Toplantı Notu' ? 'selected' : '' }}>Toplantı Notu</option>
                            <option value="Proje Şablonu" {{ $knowledge->category == 'Proje Şablonu' ? 'selected' : '' }}>Proje Şablonu</option>
                            <option value="Diğer" {{ $knowledge->category == 'Diğer' ? 'selected' : '' }}>Diğer</option>
                            <option value="Proje Dosyası" {{ $knowledge->category == 'Proje Dosyası' ? 'selected' : '' }}>Proje Dosyası</option>                      
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label required">Ekleyen / Yazar</label>
                        <input type="text" class="form-control" name="author" value="{{ $knowledge->author }}" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Açıklama / Özet</label>
                        <textarea class="form-control" name="description" rows="3">{{ $knowledge->description }}</textarea>
                    </div>
                </div>
                <div class="card-footer text-end">
                    <a href="{{ route('admin.knowledge.index') }}" class="btn btn-link">İptal</a>
                    <button type="submit" class="btn btn-primary">Değişiklikleri Kaydet</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection