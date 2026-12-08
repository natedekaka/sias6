@extends('layouts.app')

@section('title', $guru->exists ? 'Ubah Akun Guru' : 'Tambah Akun Guru')

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $guru->exists ? 'Ubah Akun Guru' : 'Tambah Akun Guru' }}</h1>
            <p class="muted">Akun dipakai untuk masuk sesuai peran. Satu akun hanya memiliki satu peran.</p>
        </div>
        <a class="btn btn-ghost" href="{{ route('admin.gurus.index') }}">Kembali</a>
    </div>

    <div class="form-card">
        <form method="POST"
              action="{{ $guru->exists ? route('admin.gurus.update', $guru) : route('admin.gurus.store') }}">
            @csrf
            @if ($guru->exists)
                @method('PUT')
            @endif

            <label for="name">Nama lengkap</label>
            <input id="name" type="text" name="name" value="{{ old('name', $guru->name) }}" required>
            @error('name') <p class="field-error">{{ $message }}</p> @enderror

            <div class="form-grid two">
                <div>
                    <label for="nip">NIP (opsional)</label>
                    <input id="nip" type="text" name="nip" value="{{ old('nip', $guru->nip) }}">
                    @error('nip') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="role">Peran</label>
                    <select id="role" name="role" required>
                        @foreach ($teacherRoles as $value => $label)
                            <option value="{{ $value }}" @selected(old('role', $guru->role ?: \App\Models\User::ROLE_WALI_KELAS) === $value)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                    @error('role') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email', $guru->email) }}" required>
            @error('email') <p class="field-error">{{ $message }}</p> @enderror

            <div class="form-grid two">
                <div>
                    <label for="password">Password {{ $guru->exists ? '(kosongkan bila tidak diubah)' : '' }}</label>
                    <input id="password" type="password" name="password" @required(! $guru->exists)>
                    @error('password') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="password_confirmation">Ulangi password</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" @required(! $guru->exists)>
                </div>
            </div>

            <label class="checkbox">
                <input type="checkbox" name="is_active" value="1"
                       @checked(old('is_active', $guru->exists ? $guru->is_active : true))>
                Akun aktif
            </label>

            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Simpan</button>
                <a class="btn btn-ghost" href="{{ route('admin.gurus.index') }}">Batal</a>
            </div>
        </form>
    </div>
@endsection
