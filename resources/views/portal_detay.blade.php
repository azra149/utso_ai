@extends('layouts.portal')
@section('title', $i->title)
@section('content')
<div class="card card-body">
    <span class="text-muted">{{ \App\Models\PortalContent::TURLER[$i->type] ?? '' }}</span>
    <h1>{{ $i->title }}</h1>
    @if($i->image_path)<img src="{{ asset($i->image_path) }}" alt="{{ $i->title }}" style="max-width:420px" class="mb-3">@endif
    <p class="fw-bold">{{ $i->summary }}</p>
    <div>{!! nl2br(e($i->content)) !!}</div>
    @foreach(['Partner türü' => $i->partner_type, 'Ortaklar' => $i->partners, 'Yer' => $i->location, 'Başlangıç' => $i->start_date?->format('d.m.Y'), 'Bitiş' => $i->end_date?->format('d.m.Y'), 'Son kontrol' => $i->checked_at?->format('d.m.Y')] as $ad => $deger)
        @if($deger)<div><b>{{ $ad }}:</b> {{ $deger }}</div>@endif
    @endforeach
    @if($i->source_url)<a href="{{ $i->source_url }}" target="_blank" rel="noopener" class="mt-2">Kaynağa git →</a>@endif
</div>
@endsection
