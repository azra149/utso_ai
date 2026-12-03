<div class="d-flex flex-wrap gap-2 mb-3">
    <a href="{{ route('admin.takip.ozet') }}" class="btn btn-sm {{ request()->routeIs('admin.takip.ozet') ? 'btn-primary' : 'btn-outline-secondary' }}">Genel Sekreterlik görünümü</a>
    <a href="{{ route('admin.takip.birim') }}" class="btn btn-sm {{ request()->routeIs('admin.takip.birim') ? 'btn-primary' : 'btn-outline-secondary' }}">Birim / Bölüm görünümü</a>
    <a href="{{ route('admin.tower') }}" class="btn btn-sm btn-outline-secondary">Kontrol Merkezi (ayrıntı)</a>
</div>