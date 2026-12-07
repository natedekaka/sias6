@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
    <div class="auth-card">
        <h1>Masuk SIAS6</h1>
        <p class="muted">Sistem Informasi Absensi Siswa — SMA Negeri 6 Cimahi</p>

        @if ($errors->any())
            <div class="alert alert-error">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('login.store') }}">
            @csrf

            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}"
                   autocomplete="username" required autofocus>

            <label for="password">Password</label>
            <input id="password" type="password" name="password"
                   autocomplete="current-password" required>

            <label class="checkbox">
                <input type="checkbox" name="remember" value="1">
                Ingat saya
            </label>

            <button class="btn btn-primary" type="submit">Masuk</button>
        </form>

        <p class="hint">Akun dikelola oleh administrator sekolah.</p>
    </div>
@endsection
