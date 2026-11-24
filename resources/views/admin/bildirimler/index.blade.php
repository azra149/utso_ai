@extends('layouts.admin')

@section('title', 'Bildirimler - UTSO')
@section('header', 'Bildirimler')

@section('content')

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div class="text-muted">
        Günlük uyarı özeti her sabah hazırlanır: geciken işler, yaklaşan son başvurular ve onay bekleyen konular.
    </div>
    <form method="POST" action="{{ route('admin.bildirimler.okundu') }}">
        @csrf
        <button type="submit" class="btn btn-outline-primary btn-sm">Tümünü okundu say</button>
    </form>
</div>

@forelse($bildirimler as $b)
    @php $veri = $b->data; @endphp
    <div class="card mb-3" @if(! $b->read_at) style="border-color: #1D5278;" @endif>
        <div class="card-header">
            <h3 class="card-title">{{ $veri['baslik'] ?? 'Bildirim' }}</h3>
            <div class="card-actions">
                @if(! $b->read_at)
                    <span class="badge bg-blue-lt">Yeni</span>
                @endif
                <span class="text-muted ms-2">{{ $b->created_at->format('d.m.Y H:i') }}</span>
            </div>
        </div>
        <div class="card-body">
            <ul class="mb-0">
                @foreach(($veri['maddeler'] ?? []) as $madde)
                    <li>{{ $madde }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@empty
    <div class="card">
        <div class="card-body text-muted">
            Henüz bildirim yok. Uyarılar her sabah otomatik hazırlanır; hemen denemek için terminalde
            <code>php artisan uyari:gonder --zorla</code> yazabilirsiniz.
        </div>
    </div>
@endforelse

<div class="mt-3">{{ $bildirimler->links('pagination::bootstrap-5') }}</div>
@endsection
