@extends('layouts.app')

@section('title', 'Profil Saya')

@section('content')
    <div class="page-head">
        <div>
            <h1>Profil Saya</h1>
            <p class="muted">
                <span class="badge">{{ $user->roleLabel() }}</span>
                @if ($user->homeroomRombels->isNotEmpty())
                    Wali: {{ $user->homeroomRombels->map(fn ($r) => $r->label())->join(', ') }}
                @endif
                @if ($user->piketRombels->isNotEmpty())
                    Piket: {{ $user->piketRombels->map(fn ($r) => $r->label())->join(', ') }}
                @endif
            </p>
        </div>
    </div>

    <div class="form-card">
        <h2>Data diri</h2>
        <form method="POST" action="{{ route('profile.update') }}">
            @csrf
            @method('PUT')

            <label for="name">Nama lengkap</label>
            <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required>
            @error('name') <p class="field-error">{{ $message }}</p> @enderror

            <div class="form-grid two">
                <div>
                    <label for="nip">NIP (opsional)</label>
                    <input id="nip" type="text" name="nip" value="{{ old('nip', $user->nip) }}">
                    @error('nip') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required>
                    @error('email') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <label for="current_password">Password saat ini (wajib bila mengganti email)</label>
            <input id="current_password" type="password" name="current_password" autocomplete="current-password">
            @error('current_password') <p class="field-error">{{ $message }}</p> @enderror

            <div class="form-actions">
                <button class="btn btn-primary" type="submit">@include('partials.icon', ['name' => 'check']) Simpan profil</button>
            </div>
        </form>
    </div>

    <div class="form-card">
        <h2>Ganti password</h2>
        <form method="POST" action="{{ route('profile.password') }}">
            @csrf
            @method('PUT')

            <label for="password_current">Password saat ini</label>
            <input id="password_current" type="password" name="current_password" autocomplete="current-password" required>
            @error('current_password') <p class="field-error">{{ $message }}</p> @enderror

            <div class="form-grid two">
                <div>
                    <label for="password">Password baru (minimal 8 karakter)</label>
                    <input id="password" type="password" name="password" autocomplete="new-password" required>
                    @error('password') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="password_confirmation">Ulangi password baru</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>
                </div>
            </div>

            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Ubah password</button>
            </div>
        </form>
    </div>
@endsection
