@extends('layouts.admin')

@section('title', 'Bildirimler - UTSO')
@section('header', 'Bildirimler')

@section('content')

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div class="text-muted">
        Yeni kayıt talepleri, geciken işler, yaklaşan son başvurular ve onay bekleyen konular burada görünür.
    </div>
    <div class="d-flex gap-2">
        <form method="POST" action="{{ route('admin.bildirimler.hazirla') }}">
            @csrf
            <button type="submit" class="btn btn-outline-primary btn-sm">Uyarıları yenile</button>
        </form>
        <form method="POST" action="{{ route('admin.bildirimler.okundu') }}">
            @csrf
            <button type="submit" class="btn btn-outline-primary btn-sm">Tümünü okundu say</button>
        </form>
    </div>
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
            @if(! empty($veri['link']))
                <div class="mt-3">
                    <a href="{{ $veri['link'] }}" class="btn btn-primary btn-sm">{{ $veri['link_metin'] ?? 'Git' }}</a>
                </div>
            @endif
        </div>
    </div>
@empty
    <div class="card">
        <div class="card-body text-muted">
            Henüz bildirim yok. Yeni bir kayıt talebi geldiğinde, bir iş geciktiğinde ya da bir çağrının son başvuru tarihi yaklaştığında burada görünür.
        </div>
    </div>
@endforelse

<div class="mt-3">{{ $bildirimler->links('pagination::bootstrap-5') }}</div>
@endsection
