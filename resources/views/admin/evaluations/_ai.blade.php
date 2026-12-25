@php
    $analizler = \App\Models\Analysis::where('type', 'go_oneri')
        ->where('subject_type', \App\Models\Evaluation::class)
        ->where('subject_id', $evaluation->id)
        ->latest()
        ->take(5)
        ->get();
    $son = $analizler->first();
    $r = $son ? ($son->result ?? []) : [];
    $renkler = ['GO' => 'success', 'NO-GO' => 'danger'];
@endphp

<div class="card mt-3">
    <div class="card-header">
        <h3 class="card-title">Yapay Zekâ Önerisi (GO / NO-GO Asistanı)</h3>
    </div>
    <div class="card-body">
        @if(session('ai_hata'))
            <div class="alert alert-warning">{{ session('ai_hata') }}</div>
        @endif

        <p class="text-muted">
            Yapay zekâ, 15 kriter cevabına ve bağlı fon çağrısına bakarak GO / Revizyon / NO-GO önerir ve etkileri gerekçelendirir.
            Bu bir taslaktır. Kararı ve onayı yukarıdaki formda siz verirsiniz.
        </p>

        <form action="{{ route('admin.evaluations.ai', $evaluation->id) }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-outline-primary">
                {{ $son ? 'Öneriyi yenile' : 'Yapay zekâ önerisi al' }}
            </button>
            <span class="text-muted small ms-2">10-30 saniye sürebilir.</span>
        </form>

        @if($son)
            <hr>
            <div class="mb-3">
                <span class="badge bg-{{ $renkler[$r['oneri'] ?? ''] ?? 'warning' }} fs-4">
                    {{ $r['oneri'] ?? '-' }}
                </span>
                <span class="text-muted small ms-2">
                    Kural puanı: {{ $r['kural_puani'] ?? '-' }}/100 · Kural önerisi: {{ $r['kural_onerisi'] ?? '-' }}
                    · {{ $son->created_at->format('d.m.Y H:i') }}
                    @if($son->model_used) · {{ $son->model_used }} @endif
                </span>
            </div>

            @if(!empty($r['ozet']))
                <p>{{ $r['ozet'] }}</p>
            @endif

            @if(!empty($r['etkiler']))
                <div class="table-responsive mb-3">
                    <table class="table table-vcenter">
                        <thead>
                            <tr><th style="width:20%">Alan</th><th style="width:15%">Değerlendirme</th><th>Gerekçe</th></tr>
                        </thead>
                        <tbody>
                            @foreach($r['etkiler'] as $etki)
                                <tr>
                                    <td>{{ $etki['alan'] ?? '' }}</td>
                                    <td>{{ $etki['degerlendirme'] ?? '' }}</td>
                                    <td>{{ $etki['gerekce'] ?? '' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @php
                // Eski kayıtlar 'guclu_yonler' ve 'riskler' adlarını kullanır
                $artilar = $r['artilar'] ?? $r['guclu_yonler'] ?? [];
                $eksiler = $r['eksiler'] ?? array_map(fn ($m) => ['metin' => $m], $r['riskler'] ?? []);
            @endphp
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <div class="card h-100 border-success"><div class="card-body">
                        <h4 class="text-success">Artılar</h4>
                        <ul class="mb-0">
                            @forelse($artilar as $madde)<li>{{ $madde }}</li>@empty<li>Bilgi yok</li>@endforelse
                        </ul>
                    </div></div>
                </div>
                <div class="col-md-6">
                    <div class="card h-100 border-danger"><div class="card-body">
                        <h4 class="text-danger">Eksiler</h4>
                        <ul class="mb-0">
                            @forelse($eksiler as $e)
                                <li>
                                    @if(!empty($e['tur']))<span class="badge bg-red-lt me-1">{{ $e['tur'] }}</span>@endif
                                    {{ $e['metin'] }}
                                    @if(!empty($e['dayanak']))<div class="small text-muted">Dayanak: {{ $e['dayanak'] }}</div>@endif
                                </li>
                            @empty
                                <li>Bilgi yok</li>
                            @endforelse
                        </ul>
                    </div></div>
                </div>
            </div>
            <div class="small text-muted mb-3">Bu çıktı bilgilendirme amaçlıdır; nihai karar resmî çağrı dokümanına göre verilmelidir.</div>


                    @endif
                @endforeach
            </div>

            @if($analizler->count() > 1)
                <div class="text-muted small">
                    Önceki öneriler:
                    @foreach($analizler->skip(1) as $eski)
                        {{ $eski->created_at->format('d.m.Y H:i') }} ({{ $eski->result['oneri'] ?? '-' }}){{ $loop->last ? '' : ' · ' }}
                    @endforeach
                </div>
            @endif
        @endif
    </div>
</div>