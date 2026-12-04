@extends('layouts.admin')

@section('title', 'Sözlükte Bulunamayan Aramalar - UTSO')
@section('header', 'Sözlükte Bulunamayan Aramalar')

@section('content')
<div class="card">
    <div class="card-body">
        <p class="text-muted mb-0">Bu kelimeler yönlendirici sözlüğünde yok. Sık aranan bir kelime varsa <code>resources/data/yonlendirme.json</code> dosyasında ilgili kategorinin <code>kelimeler</code> listesine ekleyin; bir sonraki aramada doğrudan bulunur.</p>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead><tr><th>Aranan kelime</th><th>Kaç kez</th><th>Son arama</th></tr></thead>
            <tbody>
            @forelse($kayitlar as $k)
                <tr>
                    <td class="fw-bold">{{ $k->sorgu }}</td>
                    <td>{{ $k->sayac }}</td>
                    <td>{{ optional($k->son_arama)->format('d.m.Y H:i') }}</td>
                </tr>
            @empty
                <tr><td colspan="3" class="text-center text-muted py-4">Henüz bulunamayan arama yok.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection