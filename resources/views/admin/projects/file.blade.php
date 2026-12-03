@extends('layouts.admin')

@section('title', 'Proje Dosyası - UTSO')
@section('header', 'Standart Proje Dosyası')

@section('content')
<div class="row row-cards">
    <div class="col-12">
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="fw-bold fs-3">{{ $project->title }}</div>
                        <div class="text-muted">Her belge: Proje → İş Paketi → Faaliyet → Belge Türü (klasör) → Tarih düzeninde kaydedilir.</div>
                    </div>
                    <div class="text-end">
                        <div class="fs-2 fw-bold">{{ $dolu }} / {{ count($klasorler) }}</div>
                        <div class="text-muted small">klasörde belge var</div>
                    </div>
                </div>
                <div class="progress mt-3">
                    <div class="progress-bar bg-success" style="width: {{ round($dolu / max(1, count($klasorler)) * 100) }}%"></div>
                </div>
                <div class="mt-3">
                    <a href="{{ route('admin.projects.index') }}" class="btn btn-link">← Proje listesine dön</a>
                </div>
            </div>
        </div>
    </div>

    @foreach($klasorler as $kod => $k)
        @php $liste = $belgeler->get($kod, collect()); @endphp
        <div class="col-md-6 col-xl-4" id="k{{ $kod }}">
            <div class="card h-100">
                <div class="card-header">
                    <h3 class="card-title">{{ $kod }} – {{ $k['ad'] }}</h3>
                    <div class="card-actions">
                        <span class="badge {{ $liste->count() ? 'bg-green-lt' : 'bg-secondary-lt' }}">{{ $liste->count() }} belge</span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="text-muted small mb-2">Örnek: {{ $k['ornek'] }}</div>

                    @forelse($liste as $b)
                        <div class="border-bottom py-2">
                            <div class="fw-bold">{{ $b->title }}</div>
                            <div class="text-muted small">
                                {{ $b->doc_date ? $b->doc_date->format('d.m.Y') : '-' }}
                                @if($b->task && $b->task->workPackage) · İş Paketi: {{ $b->task->workPackage->code }} @endif
                                @if($b->task) · Faaliyet: {{ $b->task->title }} @endif
                                · {{ $b->author }}
                            </div>
                            <div class="btn-list mt-1">
                                @if($b->file_path)
                                    <a href="{{ asset('storage/' . $b->file_path) }}" target="_blank" class="btn btn-sm btn-outline-success">İndir</a>
                                @endif
                                @hasanyrole('super-admin|yonetici|uzman')
                                    <form action="{{ route('admin.projects.file.destroy', [$project->id, $b->id]) }}" method="POST"
                                          onsubmit="return confirm('Bu belge silinsin mi?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Sil</button>
                                    </form>
                                @endhasanyrole
                            </div>
                        </div>
                    @empty
                        <div class="text-muted small">Bu klasörde henüz belge yok.</div>
                    @endforelse

                    <details class="mt-3">
                        <summary class="btn btn-sm btn-outline-primary">+ Belge ekle</summary>
                        <form action="{{ route('admin.projects.file.store', $project->id) }}" method="POST" enctype="multipart/form-data" class="mt-3"
                              onsubmit="var b=this.querySelector('button[type=submit]'); b.disabled=true; b.innerText='Yükleniyor...';">
                            @csrf
                            <input type="hidden" name="folder" value="{{ $kod }}">

                            <div class="mb-2">
                                <label class="form-label">Belge adı</label>
                                <input type="text" name="title" class="form-control" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Dosya (en fazla 10 MB)</label>
                                <input type="file" name="document" class="form-control" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Belge tarihi</label>
                                <input type="date" name="doc_date" class="form-control" value="{{ now()->toDateString() }}">
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Bağlı faaliyet (isteğe bağlı)</label>
                                <select name="task_id" class="form-select">
                                    <option value="">Seçilmedi</option>
                                    @foreach($gorevler as $g)
             <option value="{{ $g->id }}">{{ $g->workPackage ? '[' . $g->workPackage->code . '] ' : '' }}{{ \Illuminate\Support\Str::limit($g->title, 60) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Not (isteğe bağlı)</label>
                                <textarea name="description" class="form-control" rows="2"></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm">Yükle</button>
                        </form>
                    </details>
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection