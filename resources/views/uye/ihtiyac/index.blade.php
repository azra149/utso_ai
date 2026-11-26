@extends('layouts.uye')

@section('title', 'Bildirimlerim - UTSO')
@section('header', 'Bildirimlerim')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div class="text-muted">Gönderdiğiniz ihtiyaç ve problem bildirimleri ile değerlendirme durumları.</div>
    <a href="{{ route('uye.ihtiyac.create') }}" class="btn btn-primary">Yeni bildirim</a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr><th>Başlık</th><th>Sektör</th><th>Aciliyet</th><th>Tarih</th><th>Durum</th><th class="text-end">İşlem</th></tr>
            </thead>
            <tbody>
                @forelse($ihtiyaclar as $d)
                    @php $durum = $d->uyeDurumu(); @endphp
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $d->title }}</div>
                            <div class="text-muted small">{{ \Illuminate\Support\Str::limit($d->description, 110) }}</div>
                        </td>
                        <td>{{ $d->sector }}</td>
                        <td>{{ $d->priority }}</td>
                        <td class="text-nowrap">{{ $d->created_at->format('d.m.Y') }}</td>
                        <td><span class="badge {{ $durum[1] }}">{{ $durum[0] }}</span></td>
                        <td class="text-end text-nowrap">
                            @if(in_array($d->status, ['Beklemede', 'Revizyon'], true))
                                <a href="{{ route('uye.ihtiyac.edit', $d) }}" class="btn btn-outline-primary btn-sm">Düzenle</a>
                            @endif
                            @if($d->status === 'Beklemede')
                                <form method="POST" action="{{ route('uye.ihtiyac.destroy', $d) }}" class="d-inline"
                                      onsubmit="return confirm('Bu bildirim silinsin mi?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Sil</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                            Henüz bir bildiriminiz yok.
                            <a href="{{ route('uye.ihtiyac.create') }}">İlk bildirimi oluşturun.</a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $ihtiyaclar->links('pagination::bootstrap-5') }}</div>
@endsection
