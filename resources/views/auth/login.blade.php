@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
    <div class="auth-card">
        <h1>Masuk {{ $schoolProfile->app_name ?? 'SIAS6' }}</h1>
        <p class="muted">Sistem Informasi Absensi Siswa — {{ $schoolProfile->school_name ?? 'SMA Negeri 6 Cimahi' }}</p>

        @if ($errors->any())
            <div class="alert alert-error">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('login.store') }}">
            @csrf

            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}"
                   autocomplete="username" required autofocus>

            <label for="password">Password</label>
            <div class="password-field">
                <input id="password" type="password" name="password"
                       autocomplete="current-password" required>
                <button class="password-toggle" type="button"
                        data-password-toggle aria-controls="password" aria-pressed="false">
                    Lihat
                </button>
            </div>

            <label class="checkbox">
                <input type="checkbox" name="remember" value="1">
                Ingat saya
            </label>

            <button class="btn btn-primary" type="submit">Masuk</button>
        </form>

        <p class="hint">Akun dikelola oleh administrator sekolah.</p>
    </div>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-password-toggle]').forEach((button) => {
            const input = document.getElementById(button.getAttribute('aria-controls'));

            if (!input) {
                return;
            }

            button.addEventListener('click', () => {
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                button.textContent = show ? 'Sembunyikan' : 'Lihat';
                button.setAttribute('aria-pressed', show ? 'true' : 'false');
            });
        });
    </script>
@endpush
