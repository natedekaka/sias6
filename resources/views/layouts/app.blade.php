<!DOCTYPE html>
<html lang="id" data-theme="terang">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f4f6fb">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Beranda') — SIAS6</title>
    <script>
        (function () {
            var themes = ['terang', 'gelap', 'hijau', 'sepia'];
            var pref = 'system';

            try {
                pref = localStorage.getItem('sias6-theme') || 'system';
            } catch (e) {}

            var theme = themes.indexOf(pref) >= 0
                ? pref
                : (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'gelap' : 'terang');

            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <header class="topbar">
        <a class="brand" href="{{ route('home') }}">
            @if (! empty($schoolProfile?->logo_path))
                <span class="brand-mark brand-mark-logo"><img src="{{ $schoolProfile->logoUrl() }}" alt=""></span>
            @else
                <span class="brand-mark" aria-hidden="true">@include('partials.icon', ['name' => 'check'])</span>
            @endif
            SIAS6
        </a>

        <div class="topbar-user">
            @auth
                <a class="btn btn-ghost" href="{{ route('attendance.index') }}">@include('partials.icon', ['name' => 'attendance']) Absensi</a>
                <a class="btn btn-ghost" href="{{ route('reports.school') }}">@include('partials.icon', ['name' => 'chart']) Laporan</a>
                <span class="badge">{{ auth()->user()->roleLabel() }}</span>
                <a class="btn btn-ghost" href="{{ route('profile.edit') }}" title="Profil saya">@include('partials.icon', ['name' => 'user']) {{ auth()->user()->name }}</a>
            @endauth

            <details class="theme-menu">
                <summary class="btn btn-ghost" title="Ganti tema tampilan">@include('partials.icon', ['name' => 'sun']) Tema</summary>
                <div class="theme-menu-list" role="group" aria-label="Pilih tema tampilan">
                    <button type="button" class="theme-choice" data-theme-choice="system" aria-pressed="false">
                        <span class="theme-dot theme-dot-system" aria-hidden="true"></span>
                        Ikuti sistem
                    </button>
                    <button type="button" class="theme-choice" data-theme-choice="terang" aria-pressed="false">
                        <span class="theme-dot theme-dot-terang" aria-hidden="true"></span>
                        Terang
                    </button>
                    <button type="button" class="theme-choice" data-theme-choice="gelap" aria-pressed="false">
                        <span class="theme-dot theme-dot-gelap" aria-hidden="true"></span>
                        Gelap
                    </button>
                    <button type="button" class="theme-choice" data-theme-choice="hijau" aria-pressed="false">
                        <span class="theme-dot theme-dot-hijau" aria-hidden="true"></span>
                        Hijau
                    </button>
                    <button type="button" class="theme-choice" data-theme-choice="sepia" aria-pressed="false">
                        <span class="theme-dot theme-dot-sepia" aria-hidden="true"></span>
                        Sepia
                    </button>
                </div>
            </details>

            @auth
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-ghost" type="submit">@include('partials.icon', ['name' => 'logout']) Keluar</button>
                </form>
            @endauth
        </div>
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
                    <a href="{{ route('admin.dashboard') }}" @class(['active' => request()->routeIs('admin.dashboard')])>@include('partials.icon', ['name' => 'grid']) Dashboard</a>
                    <a href="{{ route('attendance.index') }}" @class(['active' => request()->routeIs('attendance.*')])>@include('partials.icon', ['name' => 'attendance']) Absensi</a>
                    <a href="{{ route('reports.school') }}" @class(['active' => request()->routeIs('reports.*')])>@include('partials.icon', ['name' => 'chart']) Laporan</a>
                    <a href="{{ route('admin.academic-years.index') }}" @class(['active' => request()->routeIs('admin.academic-years.*')])>@include('partials.icon', ['name' => 'calendar']) Tahun Ajaran</a>
                    <a href="{{ route('admin.semesters.index') }}" @class(['active' => request()->routeIs('admin.semesters.*')])>@include('partials.icon', ['name' => 'book']) Semester</a>
                    <a href="{{ route('admin.rombels.index') }}" @class(['active' => request()->routeIs('admin.rombels.*')])>@include('partials.icon', ['name' => 'users']) Rombel</a>
                    <a href="{{ route('admin.students.index') }}" @class(['active' => request()->routeIs('admin.students.index', 'admin.students.create', 'admin.students.edit')])>@include('partials.icon', ['name' => 'student']) Siswa</a>
                    <a href="{{ route('admin.students.import.create') }}" @class(['active' => request()->routeIs('admin.students.import.*')])>@include('partials.icon', ['name' => 'upload']) Import Siswa</a>
                    <a href="{{ route('admin.users.index') }}" @class(['active' => request()->routeIs('admin.users.*')])>@include('partials.icon', ['name' => 'user']) Pengguna</a>
                    <a href="{{ route('admin.gurus.index') }}" @class(['active' => request()->routeIs('admin.gurus.*')])>@include('partials.icon', ['name' => 'briefcase']) Guru</a>
                    <a href="{{ route('admin.school-profile.edit') }}" @class(['active' => request()->routeIs('admin.school-profile.*')])>@include('partials.icon', ['name' => 'building']) Profil Sekolah</a>
                    <a href="{{ route('admin.holidays.index') }}" @class(['active' => request()->routeIs('admin.holidays.*')])>@include('partials.icon', ['name' => 'calendar-x']) Hari Libur</a>
                </nav>
            @endif
        @endauth

        @yield('content')
    </main>

    <script>
        (function () {
            var storageKey = 'sias6-theme';
            var themes = ['terang', 'gelap', 'hijau', 'sepia'];
            var colors = { terang: '#f4f6fb', gelap: '#0b1220', hijau: '#f0f7f2', sepia: '#f5efe2' };
            var meta = document.querySelector('meta[name="theme-color"]');
            var media = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

            function preference() {
                try {
                    return localStorage.getItem(storageKey) || 'system';
                } catch (e) {
                    return 'system';
                }
            }

            function resolve(pref) {
                if (themes.indexOf(pref) >= 0) {
                    return pref;
                }

                return media && media.matches ? 'gelap' : 'terang';
            }

            function apply(pref) {
                var theme = resolve(pref);
                document.documentElement.setAttribute('data-theme', theme);

                if (meta) {
                    meta.setAttribute('content', colors[theme] || colors.terang);
                }

                document.querySelectorAll('[data-theme-choice]').forEach(function (button) {
                    button.setAttribute('aria-pressed', button.getAttribute('data-theme-choice') === pref ? 'true' : 'false');
                });
            }

            apply(preference());

            document.querySelectorAll('[data-theme-choice]').forEach(function (button) {
                button.addEventListener('click', function () {
                    var pref = button.getAttribute('data-theme-choice');

                    try {
                        localStorage.setItem(storageKey, pref);
                    } catch (e) {}

                    apply(pref);

                    var menu = button.closest('details');
                    if (menu) {
                        menu.open = false;
                    }
                });
            });

            if (media) {
                var onSchemeChange = function () {
                    if (preference() === 'system') {
                        apply('system');
                    }
                };

                if (media.addEventListener) {
                    media.addEventListener('change', onSchemeChange);
                } else if (media.addListener) {
                    media.addListener(onSchemeChange);
                }
            }

            document.addEventListener('click', function (event) {
                document.querySelectorAll('details.theme-menu[open]').forEach(function (menu) {
                    if (!menu.contains(event.target)) {
                        menu.open = false;
                    }
                });
            });
        })();
    </script>

    @stack('scripts')
</body>
</html>
