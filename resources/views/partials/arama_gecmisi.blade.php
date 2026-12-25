{{-- Kullanım: @include('partials.arama_gecmisi', ['rota' => 'rota.adi']) --}}
@php($gecmis = app(\App\Services\AramaGecmisiServisi::class)->liste())
<div class="card mb-3">
    <div class="card-body py-2 d-flex flex-wrap align-items-center gap-2">
        <strong class="me-1">Kişiye Özel Arama:</strong>
        @forelse($gecmis as $g)
            <span class="badge bg-blue-lt d-inline-flex align-items-center gap-2">
                <a href="{{ route($rota, ['q' => $g->term]) }}" class="text-reset text-decoration-none">{{ $g->term }} ({{ $g->usage_count }})</a>
                <form method="POST" action="{{ route('arama-gecmisi.sil', $g->id) }}" class="m-0 d-inline-flex">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn-close" style="font-size:.6rem" title="Bu kelimeyi sil" aria-label="{{ $g->term }} kelimesini sil"></button>
                </form>
            </span>
        @empty
            <span class="text-muted small">Arama yaptıkça en sık kullandığınız kelimeler burada görünür.</span>
        @endforelse
        @if($gecmis->isNotEmpty())
            <form method="POST" action="{{ route('arama-gecmisi.temizle') }}" class="ms-auto">
                @csrf @method('DELETE')
                <button class="btn btn-sm btn-link text-danger">Geçmişi temizle</button>
            </form>
        @endif
    </div>
</div>
