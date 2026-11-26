@extends(request()->user()->hasAnyRole(['super-admin', 'yonetici', 'uzman', 'mali-idari', 'birim']) ? 'layouts.admin' : 'layouts.uye')

@section('title', 'Profilim - UTSO')
@section('header', 'Profilim')

@section('content')
<div class="row row-cards">

    <!-- Hesap bilgileri -->
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Hesap Bilgileri</h3>
            </div>
            <form action="{{ route('profile.update') }}" method="POST">
                @csrf
                @method('PATCH')
                <div class="card-body">
                    @if($errors->any())
                        <div class="alert alert-danger">{{ $errors->first() }}</div>
                    @endif

                    <div class="mb-3">
                        <label class="form-label required">Ad Soyad</label>
                        <input type="text" class="form-control" name="name" value="{{ old('name', $user->name) }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required">E-posta</label>
                        <input type="email" class="form-control" name="email" value="{{ old('email', $user->email) }}" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Rolünüz</label>
                            <input type="text" class="form-control" value="{{ $user->roleLabel() }}" disabled>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Kayıt Tarihi</label>
                            <input type="text" class="form-control" value="{{ $user->created_at?->format('d.m.Y') }}" disabled>
                        </div>
                    </div>
                    <div class="text-muted small">Rolünüzü sadece yönetici değiştirebilir.</div>
                </div>
                <div class="card-footer text-end">
                    <button type="submit" class="btn btn-primary">Bilgileri Kaydet</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Şifre değiştirme -->
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Şifre Değiştir</h3>
            </div>
            <form action="{{ route('profile.password') }}" method="POST" autocomplete="off">
                @csrf
                @method('PUT')
                <div class="card-body">
                    @if($errors->updatePassword->any())
                        <div class="alert alert-danger">{{ $errors->updatePassword->first() }}</div>
                    @endif

                    <div class="mb-3">
                        <label class="form-label required">Mevcut Şifre</label>
                        <input type="password" class="form-control" name="current_password" required autocomplete="current-password">
                    </div>
                    <div class="mb-3">
                        <label class="form-label required">Yeni Şifre <span class="text-muted fw-normal">(en az 8 karakter)</span></label>
                        <input type="password" class="form-control" name="password" required autocomplete="new-password">
                    </div>
                    <div class="mb-3">
                        <label class="form-label required">Yeni Şifre (tekrar)</label>
                        <input type="password" class="form-control" name="password_confirmation" required autocomplete="new-password">
                    </div>
                </div>
                <div class="card-footer text-end">
                    <button type="submit" class="btn btn-primary">Şifreyi Değiştir</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection