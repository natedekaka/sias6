@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
    <div class="auth-layout">
        <aside class="auth-brand">
            @if (! empty($schoolProfile->logo_path))
                <span class="auth-logo"><img src="{{ $schoolProfile->logoUrl() }}" alt="Logo {{ $schoolProfile->school_name ?? 'sekolah' }}"></span>
            @else
                <span class="auth-brand-mark" aria-hidden="true">@include('partials.icon', ['name' => 'check'])</span>
            @endif
            <h1>{{ $schoolProfile->app_name ?? 'SIAS6' }}</h1>
            <p class="muted"><strong>{{ $schoolProfile->school_name ?? 'SMA Negeri 6 Cimahi' }}</strong></p>
            <p class="muted">Sistem Informasi Absensi Siswa</p>
            @if (! empty($schoolProfile->address))
                <p class="muted">{{ $schoolProfile->address }}</p>
            @endif
            <ul class="auth-points">
                <li>Absensi harian per rombel</li>
                <li>Rekap, export Excel, dan cetak PDF</li>
                <li>Empat tema tampilan</li>
            </ul>
        </aside>

        <div class="auth-card">
            <h2>Masuk</h2>
            <p class="muted">Gunakan akun yang diberikan administrator sekolah.</p>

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
