@extends('layouts.app')

@section('title', 'Rekap Harian '.$rombel->name)

@section('content')
    <div class="page-head">
        <div>
            <h1>Rekap Harian {{ $rombel->name }}</h1>
            <p class="muted">{{ $rombel->academicYear?->name }} &middot; {{ $date->translatedFormat('l, d F Y') }}</p>
        </div>
        <div class="table-actions">
            <a class="btn btn-ghost" href="{{ route('attendance.show', ['rombel' => $rombel, 'date' => $date->toDateString()]) }}">Isi / Lihat</a>
            <a class="btn btn-ghost" href="{{ route('attendance.report.monthly', $rombel) }}">Rekap Bulanan</a>
        </div>
    </div>

    <form class="filter-bar" method="GET" action="{{ route('attendance.report.daily', $rombel) }}">
        <div class="field">
            <label for="date">Tanggal</label>
            <input id="date" type="date" name="date" value="{{ $date->toDateString() }}">
        </div>
        <button class="btn btn-secondary" type="submit">Tampilkan</button>
    </form>

    <div class="summary-grid">
        @foreach (\App\Models\Attendance::STATUSES as $status => $label)
            <div class="card summary-card status-border-{{ $status }}">
                <p class="muted">{{ $label }}</p>
                <h2>{{ $summary[$status] }}</h2>
            </div>
        @endforeach
    </div>

    <h2 class="section-title">Belum diabsen ({{ $notRecorded->count() }})</h2>
    <div class="card">
        @if ($notRecorded->isEmpty())
            <p class="muted">Semua siswa aktif sudah memiliki absensi pada tanggal ini.</p>
        @else
            <p>{{ $notRecorded->pluck('name')->join(', ') }}</p>
        @endif
    </div>

    <h2 class="section-title">Rincian siswa</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Siswa</th>
                    <th>Status</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($students as $student)
                    @php($attendance = $attendances->get($student->id))
                    <tr>
                        <td>
                            <strong>{{ $student->name }}</strong>
                            <div class="hint-inline">{{ $student->nisn }}</div>
                        </td>
                        <td>
                            @if ($attendance)
                                <span class="status-tag status-{{ $attendance->status }}">{{ $attendance->statusLabel() }}</span>
                            @else
                                <span class="tag">Belum diabsen</span>
                            @endif
                        </td>
                        <td>{{ $attendance?->note ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
