<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Beranda') — SIAS6</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <header class="topbar">
        <a class="brand" href="{{ route('home') }}">SIAS6</a>

        @auth
            <div class="topbar-user">
                <a class="btn btn-ghost" href="{{ route('attendance.index') }}">Absensi</a>
                <a class="btn btn-ghost" href="{{ route('reports.school') }}">Laporan</a>
                <span class="badge">{{ auth()->user()->roleLabel() }}</span>
                <span class="user-name">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-ghost" type="submit">Keluar</button>
                </form>
            </div>
        @endauth
    </header>

    <main class="container">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        @if (session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif

        @auth
            @if (auth()->user()->role === \App\Models\User::ROLE_ADMIN)
                <nav class="subnav" aria-label="Menu master data">
                    <a href="{{ route('admin.dashboard') }}" @class(['active' => request()->routeIs('admin.dashboard')])>Dashboard</a>
                    <a href="{{ route('attendance.index') }}" @class(['active' => request()->routeIs('attendance.*')])>Absensi</a>
                    <a href="{{ route('reports.school') }}" @class(['active' => request()->routeIs('reports.*')])>Laporan</a>
                    <a href="{{ route('admin.academic-years.index') }}" @class(['active' => request()->routeIs('admin.academic-years.*')])>Tahun Ajaran</a>
                    <a href="{{ route('admin.semesters.index') }}" @class(['active' => request()->routeIs('admin.semesters.*')])>Semester</a>
                    <a href="{{ route('admin.rombels.index') }}" @class(['active' => request()->routeIs('admin.rombels.*')])>Rombel</a>
                    <a href="{{ route('admin.students.index') }}" @class(['active' => request()->routeIs('admin.students.index', 'admin.students.create', 'admin.students.edit')])>Siswa</a>
                    <a href="{{ route('admin.students.import.create') }}" @class(['active' => request()->routeIs('admin.students.import.*')])>Import Siswa</a>
                    <a href="{{ route('admin.gurus.index') }}" @class(['active' => request()->routeIs('admin.gurus.*')])>Guru</a>
                    <a href="{{ route('admin.holidays.index') }}" @class(['active' => request()->routeIs('admin.holidays.*')])>Hari Libur</a>
                </nav>
            @endif
        @endauth

        @yield('content')
    </main>

    @stack('scripts')
</body>
</html>
