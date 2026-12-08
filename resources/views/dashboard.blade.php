@extends('layouts.app')

@section('title', $title)

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $title }}</h1>
            <p class="muted">{{ $description }}</p>
        </div>
        <span class="badge">{{ auth()->user()->roleLabel() }}</span>
    </div>

    @isset($stats)
        <div class="grid">
            @foreach ($stats as $label => $value)
                <div class="card">
                    <p class="muted">{{ $label }}</p>
                    <h2>{{ $value }}</h2>
                </div>
            @endforeach
        </div>

        <h2 class="section-title">Master data</h2>
        <div class="table-actions">
            <a class="btn btn-primary" href="{{ route('admin.students.index') }}">Kelola Siswa</a>
            <a class="btn btn-secondary" href="{{ route('admin.rombels.index') }}">Kelola Rombel</a>
            <a class="btn btn-secondary" href="{{ route('admin.students.import.create') }}">Import Excel</a>
        </div>
    @endisset

    <h2 class="section-title">Kehadiran hari ini</h2>
    <p class="muted">{{ $attendance['date']->translatedFormat('l, d F Y') }}</p>

    <div class="grid">
        <div class="card">
            <p class="muted">Siswa aktif</p>
            <h2>{{ $attendance['students'] }}</h2>
        </div>
        <div class="card">
            <p class="muted">Sudah diabsen</p>
            <h2>{{ $attendance['recorded'] }}</h2>
        </div>
        <div class="card">
            <p class="muted">Kehadiran</p>
            <h2>{{ $attendance['percentage'] }}%</h2>
        </div>
        <div class="card">
            <p class="muted">Kelas belum diabsen</p>
            <h2>{{ $attendance['unrecorded']->count() }}</h2>
        </div>
    </div>

    <div class="card">
        @if ($attendance['unrecorded']->isEmpty())
            <p class="muted">Semua kelas yang dapat Anda akses sudah memiliki absensi hari ini.</p>
        @else
            <p><strong>Belum diabsen:</strong></p>
            <div class="table-actions" style="margin-top: 0.5rem;">
                @foreach ($attendance['unrecorded'] as $rombel)
                    <a class="btn btn-ghost btn-sm"
                       href="{{ route('attendance.show', ['rombel' => $rombel, 'date' => $attendance['date']->toDateString()]) }}">
                        {{ $rombel->name }}
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    <h2 class="section-title">Siswa alpa terbanyak bulan ini</h2>
    <div class="table-wrap">
        @if ($topAbsent->isEmpty())
            <p class="empty">Belum ada data Alpa pada bulan ini.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Siswa</th>
                        <th>NISN</th>
                        <th>Jumlah Alpa</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($topAbsent as $row)
                        <tr>
                            <td><strong>{{ $row->name }}</strong></td>
                            <td>{{ $row->nisn }}</td>
                            <td>{{ $row->total }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <h2 class="section-title">Pintasan</h2>
    <div class="table-actions">
        <a class="btn btn-primary" href="{{ route('attendance.index') }}">Buka Absensi</a>
        <a class="btn btn-secondary" href="{{ route('reports.school') }}">Rekap &amp; Laporan</a>
    </div>
@endsection
