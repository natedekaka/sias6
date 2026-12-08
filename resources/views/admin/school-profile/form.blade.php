@extends('layouts.app')

@section('title', 'Profil Sekolah')

@section('content')
    <div class="page-head">
        <div>
            <h1>Profil Sekolah</h1>
            <p class="muted">Identitas ini tampil di halaman login dan kop laporan PDF.</p>
        </div>
    </div>

    <div class="form-card">
        <form method="POST" action="{{ route('admin.school-profile.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="form-grid two">
                <div>
                    <label for="school_name">Nama sekolah</label>
                    <input id="school_name" type="text" name="school_name" value="{{ old('school_name', $schoolProfile->school_name) }}" required>
                    @error('school_name') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="app_name">Nama aplikasi</label>
                    <input id="app_name" type="text" name="app_name" value="{{ old('app_name', $schoolProfile->app_name) }}" required>
                    @error('app_name') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <label for="address">Alamat (opsional)</label>
            <textarea id="address" name="address" rows="2">{{ old('address', $schoolProfile->address) }}</textarea>
            @error('address') <p class="field-error">{{ $message }}</p> @enderror

            <div class="form-grid two">
                <div>
                    <label for="phone">Telepon (opsional)</label>
                    <input id="phone" type="text" name="phone" value="{{ old('phone', $schoolProfile->phone) }}">
                    @error('phone') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="email">Email sekolah (opsional)</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $schoolProfile->email) }}">
                    @error('email') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="form-grid two">
                <div>
                    <label for="principal_name">Nama kepala sekolah (opsional)</label>
                    <input id="principal_name" type="text" name="principal_name" value="{{ old('principal_name', $schoolProfile->principal_name) }}">
                    @error('principal_name') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="principal_nip">NIP kepala sekolah (opsional)</label>
                    <input id="principal_nip" type="text" name="principal_nip" value="{{ old('principal_nip', $schoolProfile->principal_nip) }}">
                    @error('principal_nip') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <label for="logo">Logo sekolah (PNG, JPG, WEBP, atau SVG, maksimal 2 MB)</label>
            <input id="logo" type="file" name="logo" accept=".png,.jpg,.jpeg,.webp,.svg,image/png,image/jpeg,image/webp,image/svg+xml">
            @error('logo') <p class="field-error">{{ $message }}</p> @enderror

            @if ($schoolProfile->logo_path)
                <p>
                    <img class="school-logo-preview" src="{{ $schoolProfile->logoUrl() }}" alt="Logo sekolah saat ini">
                </p>
                <label class="checkbox">
                    <input type="checkbox" name="remove_logo" value="1">
                    Hapus logo saat ini
                </label>
            @endif

            <div class="form-actions">
                <button class="btn btn-primary" type="submit">@include('partials.icon', ['name' => 'check']) Simpan profil sekolah</button>
            </div>
        </form>
    </div>
@endsection
