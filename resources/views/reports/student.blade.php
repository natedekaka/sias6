@extends('layouts.app')

@section('title', 'Rekap Siswa')

@section('content')
    <div class="page-head">
        <div>
            <h1>Rekap Siswa</h1>
            <p class="muted">Cari satu siswa, lalu atur rentang tanggal untuk melihat ringkasan dan rincian kehadirannya.</p>
        </div>
    </div>

    <form class="filter-bar" method="GET" action="{{ route('reports.student') }}">
        <div class="field grow">
            <label for="q">Cari siswa</label>
            <input id="q" type="text" name="q" value="{{ request('q') }}" placeholder="Nama atau NISN">
        </div>
        <div class="field">
            <label for="start">Mulai</label>
            <input id="start" type="date" name="start" value="{{ $start->toDateString() }}">
        </div>
        <div class="field">
            <label for="end">Selesai</label>
            <input id="end" type="date" name="end" value="{{ $end->toDateString() }}">
        </div>
        <button class="btn btn-secondary" type="submit">@include('partials.icon', ['name' => 'search']) Tampilkan</button>
    </form>

    @if (request()->filled('q'))
        <div class="table-wrap" style="margin-bottom: 1rem;">
            @if ($results->isEmpty())
                <p class="empty">Tidak ada siswa yang cocok pada rombel yang dapat Anda lihat.</p>
            @else
                <table>
                    <thead>
                        <tr>
                            <th>Siswa</th>
                            <th>Rombel</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($results as $result)
                            <tr>
                                <td>
                                    <strong>{{ $result->name }}</strong>
                                    <div class="hint-inline">{{ $result->nisn }}</div>
                                </td>
                                <td>{{ $result->rombels->map(fn ($r) => $r->label())->join(', ') ?: '—' }}</td>
                                <td>
                                    <span class="tag {{ $result->is_active ? 'tag-aktif' : 'tag-nonaktif' }}">
                                        {{ $result->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td>
                                    <a class="btn btn-ghost btn-sm"
                                       href="{{ route('reports.student', ['q' => request('q'), 'student_id' => $result->id, 'start' => $start->toDateString(), 'end' => $end->toDateString()]) }}">
                                        Lihat Rekap
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    @endif

    @if ($student)
        <div class="page-head">
            <div>
                <h2>{{ $student->name }}</h2>
                <p class="muted">
                    NISN {{ $student->nisn }} &middot; {{ $student->genderLabel() }} &middot;
                    {{ $student->rombels->map(fn ($r) => $r->label())->join(', ') ?: 'Belum ada rombel' }}
                </p>
            </div>
            <span class="tag {{ $student->is_active ? 'tag-aktif' : 'tag-nonaktif' }}">
                {{ $student->is_active ? 'Aktif' : 'Nonaktif' }}
            </span>
        </div>

        <form class="filter-bar" method="GET" action="{{ route('reports.student') }}">
            <input type="hidden" name="student_id" value="{{ $student->id }}">
            <input type="hidden" name="q" value="{{ request('q') }}">
            <div class="field">
                <label for="detail-start">Mulai</label>
                <input id="detail-start" type="date" name="start" value="{{ $start->toDateString() }}">
            </div>
            <div class="field">
                <label for="detail-end">Selesai</label>
                <input id="detail-end" type="date" name="end" value="{{ $end->toDateString() }}">
            </div>
            <button class="btn btn-secondary" type="submit">Tampilkan Rentang</button>
        </form>

        <div class="attendance-summary">
            <span><strong>{{ $start->translatedFormat('d F Y') }} – {{ $end->translatedFormat('d F Y') }}</strong></span>
            <span>Tercatat {{ $total }} hari</span>
            @foreach ($statuses as $value => $label)
                <span>{{ $label }} {{ $summary[$value] ?? 0 }}</span>
            @endforeach
            <span>Kehadiran {{ $percentage }}%</span>
        </div>

        <div class="table-wrap">
            @if ($attendances->isEmpty())
                <p class="empty">Tidak ada catatan absensi pada rentang ini.</p>
            @else
                <table>
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Rombel</th>
                            <th>Status</th>
                            <th>Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($attendances as $attendance)
                            <tr>
                                <td>{{ $attendance->date->translatedFormat('l, d F Y') }}</td>
                                <td>{{ $attendance->rombel?->name ?? '—' }}</td>
                                <td><span class="status-tag status-{{ $attendance->status }}">{{ $attendance->statusLabel() }}</span></td>
                                <td>{{ $attendance->note ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    @endif
@endsection
