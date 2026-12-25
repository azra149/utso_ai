@extends('layouts.admin')

@section('title', 'Kurumsal Hafıza - UTSO')
@section('header', 'Kurumsal Hafıza & Bilgi Bankası')

@section('content')
<div class="row row-cards">
        @if(session('ai_hata'))
        <div class="col-12"><div class="alert alert-warning">{{ session('ai_hata') }}</div></div>
    @endif
    <!-- Yeni Doküman Ekleme Formu -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Yeni Doküman / Bilgi Ekle</h3>
            </div>
            <form action="{{ route('admin.knowledge.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="card-body">
                    @if(session('success'))
                        <div class="alert alert-success" role="alert">
                            {{ session('success') }}
                        </div>
                    @endif

                    <div class="mb-3">
                        <label class="form-label required">Doküman / Başlık Adı</label>
                        <input type="text" class="form-control" name="title" placeholder="Örn: 2026 Stratejik Plan Raporu" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label required">Kategori</label>
                        <select name="category" class="form-select" required>
                            <option value="Stratejik Plan">Stratejik Plan</option>
                            <option value="Mevzuat & Rehber">Mevzuat & Rehber</option>
                            <option value="Toplantı Notu">Toplantı Notu</option>
                            <option value="Proje Şablonu">Proje Şablonu</option>
                            <option value="Diğer">Diğer</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label required">Ekleyen / Yazar</label>
                        <input type="text" class="form-control" name="author" placeholder="Örn: Ahmet Yılmaz" required>
                    </div>

                    <!-- Dosya Yükleme Alanı -->
                    <div class="mb-3">
                        <label class="form-label">Doküman Dosyası (PDF, Word, Excel vb.)</label>
                        <input type="file" class="form-control" name="document">
                        <small class="form-hint">Maksimum dosya boyutu: 10 MB</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Açıklama / Özet</label>
                        <textarea class="form-control" name="description" rows="3" placeholder="Doküman içeriği hakkında kısa bilgi..."></textarea>
                    </div>
                </div>
                <div class="card-footer text-end">
                    <button type="submit" class="btn btn-primary">Kaydet & Dosya Yükle</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Arşivlenmiş Doküman Listesi -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Arşivlenmiş Dokümanlar</h3>
            </div>
            <div class="table-responsive">
                <form method="GET" action="{{ route('admin.knowledge.index') }}" class="p-3 d-flex gap-2">
    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Daha önce bu alanda ne yaptık? Kelime yaz ve ara…">
    <button type="submit" class="btn btn-primary">Ara</button>
</form>
                <table class="table table-vcenter card-table">
                    <thead>
                        <tr>
                            <th>Başlık / Kategori</th>
                            <th>Ekleyen</th>
                            <th>Dosya</th>
                            <th>Tarih</th>
                            <th class="w-1">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $item)
                            <tr>
                                <td>
                                    <div class="font-weight-medium">{{ $item->title }}</div>
                                    <div class="text-muted small"><span class="badge bg-purple-lt">{{ $item->category }}</span></div>
                                </td>
                                <td>{{ $item->author }}</td>
                                <td>
                                    @if($item->file_path)
                                        <a href="{{ asset('storage/' . $item->file_path) }}" target="_blank" class="btn btn-sm btn-outline-success">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2 -2v-2" /><path d="M7 11l5 5l5 -5" /><path d="M12 4l0 12" /></svg>
                                            İndir
                                        </a>
                                    @else
                                        <span class="text-muted small">Dosya Yok</span>
                                    @endif
                                </td>
                                <td class="text-muted">{{ $item->created_at?->format('d.m.Y') }}</td>
                                <td>
                                    <div class="btn-list flex-nowrap">
                                                                                @hasanyrole('super-admin|yonetici|uzman')
                                            @if($item->file_path && preg_match('/\.(pdf|docx)$/i', $item->file_path))
                                                <form action="{{ route('admin.knowledge.analyze', $item->id) }}" method="POST" onsubmit="this.querySelector('button').disabled = true; this.querySelector('button').innerText = 'Analiz ediliyor...';">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-success">AI ile analiz et</button>
                                                </form>
                                            @endif
                                        @endhasanyrole
                                        <a href="{{ route('admin.knowledge.edit', $item->id) }}" class="btn btn-sm btn-outline-primary">Düzenle</a>
                                        <form action="{{ route('admin.knowledge.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Bu kaydı silmek istediğinize emin misiniz?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Sil</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">Kurumsal hafızada henüz kayıtlı doküman bulunmuyor.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection