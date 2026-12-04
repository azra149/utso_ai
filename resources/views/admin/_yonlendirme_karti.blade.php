@php $k = $s['kategori']; @endphp
<div class="col-md-6 col-xl-4">
    <div class="card h-100">
        <div class="card-body d-flex flex-column">
            <h4 class="card-title mb-1">{{ $k['ad'] }}</h4>
            <div class="text-muted small mb-2">{{ $k['aciklama'] }}</div>
            @if(($s['seviye'] ?? null) === 2)
                <div class="mb-2"><span class="badge bg-yellow text-dark">Yazım hatası düzeltilerek eşleşti</span></div>
            @elseif(($s['seviye'] ?? null) === 3)
                <div class="mb-2"><span class="badge bg-purple text-white">Yapay zekâ önerisi: anlamca yakın</span></div>
            @elseif(($s['seviye'] ?? null) === 4)
                <div class="mb-2"><span class="badge bg-azure text-white">Anlamca yakın eşleşme</span></div>
            @endif
            @foreach(($tarihler[$k['id']] ?? []) as $cg)
                <div class="small mb-1">
                    <a href="{{ $cg->url }}" target="_blank" rel="noopener">{{ \Illuminate\Support\Str::limit($cg->title, 60) }}</a>
                    <div>{{ \Carbon\Carbon::parse($cg->deadline)->format('d.m.Y') }} · {!! \App\Support\KalanGun::rozet($cg->deadline) !!}</div>
                </div>
            @endforeach
            <div class="mt-auto d-flex flex-wrap gap-2">
                @if(!empty($k['link']))
                    <a href="{{ $k['link'] }}" target="_blank" rel="noopener" class="btn btn-sm btn-primary">Siteye git</a>
                @endif
                @if(!empty($k['ic']) && ! request()->routeIs('uye.*') && \Illuminate\Support\Facades\Route::has($k['ic']))
                    <a href="{{ route($k['ic']) }}" class="btn btn-sm btn-outline-primary">{{ $k['ic_ad'] ?? 'Sistemde aç' }}</a>
                @endif
            </div>
        </div>
    </div>
</div>