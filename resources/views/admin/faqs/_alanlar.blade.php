<div class="row g-2">
    <div class="col-md-3"><input name="category" class="form-control" placeholder="Kategori" value="{{ $faq->category ?? '' }}" required></div>
    <div class="col-md-7"><input name="question" class="form-control" placeholder="Soru" value="{{ $faq->question ?? '' }}" required></div>
    <div class="col-md-2"><input type="number" name="sort_order" class="form-control" placeholder="Sıra" value="{{ $faq->sort_order ?? 0 }}"></div>
    <div class="col-12"><textarea name="answer" class="form-control" rows="3" placeholder="Cevap" required>{{ $faq->answer ?? '' }}</textarea></div>
    <div class="col-12"><label class="form-check"><input type="checkbox" name="is_active" value="1" class="form-check-input" @checked($faq->is_active ?? true)><span class="form-check-label">Yayında</span></label>
        <label class="form-check"><input type="checkbox" name="is_public" value="1" class="form-check-input" @checked($faq->is_public ?? false)><span class="form-check-label">Giriş yapmayanlara da göster</span></label>
        @if($faq?->updated_at)<small class="text-muted">Son güncelleme: {{ $faq->updated_at->format('d.m.Y') }} {{ $faq->updated_by }}</small>@endif</div>
</div>
