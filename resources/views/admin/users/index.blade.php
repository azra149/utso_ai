@extends('layouts.admin')

@section('title', 'Kullanıcı Yönetimi - UTSO')
@section('header', 'Kullanıcı Yönetimi')

@section('content')

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

@php $bekleyen = $users->filter(fn ($u) => $u->roles->isEmpty())->count(); @endphp
@if($bekleyen > 0)
    <div class="alert alert-warning">
        <strong>{{ $bekleyen }} kullanıcı onay bekliyor.</strong>
        Aşağıdan bir rol seçip "Kaydet"e basarak hesabı onaylayabilirsiniz.
    </div>
@endif

<details class="card mb-3" {{ old('name') ? 'open' : '' }}>
    <summary class="card-header" style="cursor:pointer;">
        <h3 class="card-title">+ Yeni Kullanıcı Ekle</h3>
    </summary>
    <form action="{{ route('admin.users.store') }}" method="POST" autocomplete="off">
        @csrf
        <div class="card-body">
            <div class="row">
                <div class="col-md-3 mb-3">
                    <label class="form-label required">Ad Soyad</label>
                    <input type="text" class="form-control" name="name" value="{{ old('name') }}" required>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label required">E-posta</label>
                    <input type="email" class="form-control" name="email" value="{{ old('email') }}" required>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label required">Geçici Şifre (en az 8)</label>
                    <input type="password" class="form-control" name="password" required autocomplete="new-password">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label required">Rol</label>
                    <select name="role" class="form-select" required>
                        <option value="">Seçiniz</option>
                        @foreach($roles as $anahtar => $etiket)
                            <option value="{{ $anahtar }}" {{ old('role') == $anahtar ? 'selected' : '' }}>{{ $etiket }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
        <div class="card-footer text-end">
            <button type="submit" class="btn btn-primary">Kullanıcıyı Ekle</button>
        </div>
    </form>
</details>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Kullanıcılar ({{ $users->count() }})</h3>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th>Kullanıcı</th>
                    <th>Kayıt Tarihi</th>
                    <th>Rol</th>
                    <th>Yeni Şifre</th>
                    <th class="w-1">İşlemler</th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $u)
                    @php
                        $mevcut = $u->roles->first()?->name;
                        $kilitli = $u->hasRole('super-admin') && ! request()->user()->hasRole('super-admin');
                        $ben = $u->id === auth()->id();
                    @endphp
                    <tr>
                        <td>
                            <div class="font-weight-medium">
                                {{ $u->name }}
                                @if($ben) <span class="badge bg-azure-lt">Siz</span> @endif
                                @if(! $mevcut) <span class="badge bg-red text-red-fg">Onay bekliyor</span> @endif
                            </div>
                            <div class="text-muted small">{{ $u->email }}</div>
                            @unless($kilitli)
                                <div class="d-flex flex-wrap gap-1 mt-2" style="min-width:300px; max-width:460px;">
                                    <input type="text" name="name" form="guncelle-{{ $u->id }}" value="{{ $u->name }}"
                                           class="form-control form-control-sm" style="flex:1 1 140px;" placeholder="Ad Soyad" required>
                                    <input type="email" name="email" form="guncelle-{{ $u->id }}" value="{{ $u->email }}"
                                           class="form-control form-control-sm" style="flex:1 1 200px;" placeholder="E-posta" required>
                                </div>
                            @endunless
                        </td>
                        <td>{{ $u->created_at?->format('d.m.Y') }}</td>

                        @if($kilitli)
                            <td colspan="2"><span class="badge bg-secondary text-white">Süper Yönetici</span></td>
                            <td></td>
                        @else
                            <td style="min-width:190px;">
                                <select name="role" form="guncelle-{{ $u->id }}" class="form-select form-select-sm" {{ $ben ? 'disabled' : '' }}>
                                    <option value="">Rol yok (erişim kapalı)</option>
                                    @foreach($roles as $anahtar => $etiket)
                                        <option value="{{ $anahtar }}" {{ $mevcut == $anahtar ? 'selected' : '' }}>{{ $etiket }}</option>
                                    @endforeach
                                    @if($ben && $mevcut == 'super-admin')
                                        <option value="super-admin" selected>Süper Yönetici</option>
                                    @endif
                                </select>
                            </td>
                            <td style="min-width:190px;">
                                <input type="password" name="password" form="guncelle-{{ $u->id }}" class="form-control form-control-sm"
                                       placeholder="Boş bırakırsanız değişmez" autocomplete="new-password">
                            </td>
                            <td>
                                <div class="btn-list flex-nowrap">
                                    <form id="guncelle-{{ $u->id }}" action="{{ route('admin.users.update', $u->id) }}" method="POST">
                                        @csrf
                                        @method('PUT')
                                        <button type="submit" class="btn btn-sm btn-primary">Kaydet</button>
                                    </form>
                                    @unless($ben)
                                        <form action="{{ route('admin.users.destroy', $u->id) }}" method="POST" onsubmit="return confirm('Bu kullanıcıyı silmek istediğinize emin misiniz?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Sil</button>
                                        </form>
                                    @endunless
                                </div>
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection