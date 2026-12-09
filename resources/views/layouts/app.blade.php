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
            var themes = ['terang', 'gelap', 'hijau', 'ungu', 'sepia'];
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
    <div class="app-shell {{ auth()->check() ? 'app-shell-auth' : '' }}">
        @auth
            <aside class="sidebar" id="app-sidebar" aria-label="Navigasi utama">
                <div class="sidebar-brand">
                    @include('partials.brand')
                </div>

                <a class="sidebar-user" href="{{ route('profile.edit') }}">
                    <span class="sidebar-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                    <span class="sidebar-user-text">
                        <span class="sidebar-user-name">{{ auth()->user()->name }}</span>
                        <span class="sidebar-user-role">{{ auth()->user()->roleLabel() }}</span>
                    </span>
                </a>

                <nav class="sidebar-nav" aria-label="Menu aplikasi">
                    <div class="sidebar-group">
                        <p class="sidebar-group-label">Utama</p>
                        <a class="sidebar-link{{ request()->routeIs(auth()->user()->dashboardRoute()) ? ' active' : '' }}" href="{{ route(auth()->user()->dashboardRoute()) }}">@include('partials.icon', ['name' => 'grid']) Dashboard</a>
                        <a class="sidebar-link{{ request()->routeIs('attendance.*') ? ' active' : '' }}" href="{{ route('attendance.index') }}">@include('partials.icon', ['name' => 'attendance']) Absensi</a>
                        <a class="sidebar-link{{ request()->routeIs('reports.school', 'reports.school.*') ? ' active' : '' }}" href="{{ route('reports.school') }}">@include('partials.icon', ['name' => 'chart']) Laporan</a>
                        <a class="sidebar-link{{ request()->routeIs('reports.student') ? ' active' : '' }}" href="{{ route('reports.student') }}">@include('partials.icon', ['name' => 'student']) Rekap Siswa</a>
                    </div>

                    @if (auth()->user()->role === \App\Models\User::ROLE_ADMIN)
                        <div class="sidebar-group">
                            <p class="sidebar-group-label">Master Data</p>
                            <a class="sidebar-link{{ request()->routeIs('admin.academic-years.*') ? ' active' : '' }}" href="{{ route('admin.academic-years.index') }}">@include('partials.icon', ['name' => 'calendar']) Tahun Ajaran</a>
                            <a class="sidebar-link{{ request()->routeIs('admin.semesters.*') ? ' active' : '' }}" href="{{ route('admin.semesters.index') }}">@include('partials.icon', ['name' => 'book']) Semester</a>
                            <a class="sidebar-link{{ request()->routeIs('admin.rombels.*') ? ' active' : '' }}" href="{{ route('admin.rombels.index') }}">@include('partials.icon', ['name' => 'users']) Rombel</a>
                            <a class="sidebar-link{{ request()->routeIs('admin.students.index', 'admin.students.create', 'admin.students.edit') ? ' active' : '' }}" href="{{ route('admin.students.index') }}">@include('partials.icon', ['name' => 'student']) Siswa</a>
                            <a class="sidebar-link{{ request()->routeIs('admin.students.import.*') ? ' active' : '' }}" href="{{ route('admin.students.import.create') }}">@include('partials.icon', ['name' => 'upload']) Import Siswa</a>
                            <a class="sidebar-link{{ request()->routeIs('admin.holidays.*') ? ' active' : '' }}" href="{{ route('admin.holidays.index') }}">@include('partials.icon', ['name' => 'calendar-x']) Hari Libur</a>
                        </div>

                        <div class="sidebar-group">
                            <p class="sidebar-group-label">Sistem</p>
                            <a class="sidebar-link{{ request()->routeIs('admin.users.*') ? ' active' : '' }}" href="{{ route('admin.users.index') }}">@include('partials.icon', ['name' => 'user']) Pengguna</a>
                            <a class="sidebar-link{{ request()->routeIs('admin.gurus.*') ? ' active' : '' }}" href="{{ route('admin.gurus.index') }}">@include('partials.icon', ['name' => 'briefcase']) Guru</a>
                            <a class="sidebar-link{{ request()->routeIs('admin.school-profile.*') ? ' active' : '' }}" href="{{ route('admin.school-profile.edit') }}">@include('partials.icon', ['name' => 'building']) Profil Sekolah</a>
                        </div>
                    @endif
                </nav>

                <div class="sidebar-foot">
                    @include('partials.theme-menu')

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn btn-ghost sidebar-logout" type="submit">@include('partials.icon', ['name' => 'logout']) Keluar</button>
                    </form>
                </div>
            </aside>

            <div class="sidebar-backdrop" data-sidebar-backdrop aria-hidden="true"></div>
        @endauth

        <div class="app-main">
            <header class="topbar">
                <div class="topbar-start">
                    @auth
                        <button class="btn btn-ghost sidebar-toggle" type="button" data-sidebar-toggle aria-controls="app-sidebar" aria-expanded="false" aria-label="Buka menu navigasi">
                            @include('partials.icon', ['name' => 'menu']) <span>Menu</span>
                        </button>
                    @endauth

                    @include('partials.brand')
                </div>

                <div class="topbar-user">
                    @include('partials.theme-menu')
                </div>
            </header>

            <main class="container">
                @if (session('status'))
                    <div class="alert alert-success">{{ session('status') }}</div>
                @endif

                @if (session('error'))
                    <div class="alert alert-error">{{ session('error') }}</div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    <script>
        (function () {
            var storageKey = 'sias6-theme';
            var themes = ['terang', 'gelap', 'hijau', 'ungu', 'sepia'];
            var colors = { terang: '#f4f6fb', gelap: '#0b1220', hijau: '#f0f7f2', ungu: '#f3f0fa', sepia: '#f5efe2' };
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

        (function () {
            var toggles = document.querySelectorAll('[data-sidebar-toggle]');
            var backdrop = document.querySelector('[data-sidebar-backdrop]');

            function setOpen(open) {
                document.body.classList.toggle('sidebar-open', open);
                toggles.forEach(function (button) {
                    button.setAttribute('aria-expanded', open ? 'true' : 'false');
                });
            }

            toggles.forEach(function (button) {
                button.addEventListener('click', function () {
                    setOpen(!document.body.classList.contains('sidebar-open'));
                });
            });

            if (backdrop) {
                backdrop.addEventListener('click', function () {
                    setOpen(false);
                });
            }

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    setOpen(false);
                }
            });

            if (window.matchMedia) {
                var desktop = window.matchMedia('(min-width: 1024px)');
                var onChange = function () {
                    if (desktop.matches) {
                        setOpen(false);
                    }
                };

                if (desktop.addEventListener) {
                    desktop.addEventListener('change', onChange);
                } else if (desktop.addListener) {
                    desktop.addListener(onChange);
                }
            }
        })();
    </script>

    @stack('scripts')
</body>
</html>
