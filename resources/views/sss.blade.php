@extends(auth()->user()->hasAnyRole(['uye', 'misafir']) ? 'layouts.uye' : 'layouts.admin')

@section('title', 'Sıkça Sorulan Sorular')
@section('header', 'Sıkça Sorulan Sorular')

@section('content')
<div class="d-flex gap-2 mb-3">
    <input id="ara" class="form-control" placeholder="Soru ara...">
    @hasanyrole('super-admin|yonetici|uzman')
        <a href="{{ route('admin.faqs.index') }}" class="btn btn-primary text-nowrap">Soruları düzenle</a>
    @endhasanyrole
</div>
@forelse($sss as $kategori => $sorular)
    <div class="grup mb-3">
        <h3>{{ $kategori }}</h3>
        @foreach($sorular as $s)
            <details class="card card-body mb-2 soru">
                <summary class="fw-bold">{{ $s->question }}</summary>
                <div class="mt-2">{!! nl2br(e($s->answer)) !!}</div>
            </details>
        @endforeach
    </div>
@empty
    <p class="text-muted">Henüz soru eklenmedi.</p>
@endforelse
<script>
document.getElementById('ara').addEventListener('input', function () {
    const q = this.value.toLocaleLowerCase('tr');
    document.querySelectorAll('.grup').forEach(g => {
        let var_ = false;
        g.querySelectorAll('.soru').forEach(s => {
            const uyar = s.textContent.toLocaleLowerCase('tr').includes(q);
            s.style.display = uyar ? '' : 'none';
            var_ = var_ || uyar;
        });
        g.style.display = var_ ? '' : 'none';
    });
});
</script>
@endsection
