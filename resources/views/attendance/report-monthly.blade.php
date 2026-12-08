@extends('layouts.app')

@section('title', 'Rekap Bulanan '.$rombel->name)

@section('content')
    <div class="page-head">
        <div>
            <h1>Rekap Bulanan {{ $rombel->name }}</h1>
            <p class="muted">{{ $rombel->academicYear?->name }} &middot; {{ $month->translatedFormat('F Y') }}</p>
        </div>
        <div class="table-actions">
            <a class="btn btn-ghost" href="{{ route('attendance.report.daily', $rombel) }}">Rekap Harian</a>
            <a class="btn btn-secondary" href="{{ route('reports.school.pdf', ['month' => $month->format('Y-m'), 'rombel' => $rombel->id]) }}">Cetak PDF</a>
            <a class="btn btn-ghost" href="{{ route('attendance.report.monthly', ['rombel' => $rombel, 'month' => $previousMonth]) }}">&larr; Sebelumnya</a>
            <a class="btn btn-ghost" href="{{ route('attendance.report.monthly', ['rombel' => $rombel, 'month' => $nextMonth]) }}">Berikutnya &rarr;</a>
        </div>
    </div>

    <form class="filter-bar" method="GET" action="{{ route('attendance.report.monthly', $rombel) }}">
        <div class="field">
            <label for="month">Bulan</label>
            <input id="month" type="month" name="month" value="{{ $month->format('Y-m') }}">
        </div>
        <button class="btn btn-secondary" type="submit">Tampilkan</button>
    </form>

    <div class="card">
        <div class="meta">
            <span>Hari tercatat: <strong>{{ $recordedDays }}</strong></span>
            <span>Siswa aktif: <strong>{{ $students->count() }}</strong></span>
            <span>Persentase kehadiran = (hadir + terlambat) / hari tercatat.</span>
        </div>
    </div>

    <h2 class="section-title">Rekap per siswa</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Siswa</th>
                    @foreach (\App\Models\Attendance::STATUSES as $label)
                        <th>{{ $label }}</th>
                    @endforeach
                    <th>Tercatat</th>
                    <th>Kehadiran</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr>
                        <td>
                            <strong>{{ $row['student']->name }}</strong>
                            <div class="hint-inline">{{ $row['student']->nisn }}</div>
                        </td>
                        @foreach (array_keys(\App\Models\Attendance::STATUSES) as $status)
                            <td>{{ $row['counts'][$status] }}</td>
                        @endforeach
                        <td>
                            {{ $row['total'] }}
                            @if ($row['total'] === 0)
                                <div class="hint-inline">Belum ada data</div>
                            @endif
                        </td>
                        <td><strong>{{ $row['percentage'] }}%</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
