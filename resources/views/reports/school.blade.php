@extends('layouts.app')

@section('title', 'Rekap Sekolah')

@section('content')
    <div class="page-head">
        <div>
            <h1>Rekap Sekolah</h1>
            <p class="muted">{{ $month->translatedFormat('F Y') }} &middot; {{ $selectedRombels->count() }} rombel</p>
        </div>
        <div class="table-actions">
            <a class="btn btn-primary"
               href="{{ route('reports.school.export', request()->only(['month', 'rombel', 'status'])) }}">
                Export Excel
            </a>
            <a class="btn btn-secondary"
               href="{{ route('reports.school.pdf', request()->only(['month', 'rombel', 'status'])) }}">
                Cetak PDF
            </a>
        </div>
    </div>

    <form class="filter-bar" method="GET" action="{{ route('reports.school') }}">
        <div class="field">
            <label for="month">Bulan</label>
            <input id="month" type="month" name="month" value="{{ $month->format('Y-m') }}">
        </div>
        <div class="field">
            <label for="rombel">Rombel</label>
            <select id="rombel" name="rombel">
                <option value="">Semua rombel</option>
                @foreach ($visibleRombels as $rombel)
                    <option value="{{ $rombel->id }}" @selected($rombelId === $rombel->id)>
                        {{ $rombel->name }} — {{ $rombel->academicYear?->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">Semua status</option>
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn btn-secondary" type="submit">Tampilkan</button>
        <a class="btn btn-ghost" href="{{ route('reports.school') }}">Reset</a>
    </form>

    <div class="summary-grid">
        <div class="card summary-card">
            <p class="muted">Siswa aktif</p>
            <h2>{{ $totals['students'] }}</h2>
        </div>
        <div class="card summary-card">
            <p class="muted">Baris tercatat</p>
            <h2>{{ $totals['total'] }}</h2>
        </div>
        <div class="card summary-card">
            <p class="muted">Kehadiran</p>
            <h2>{{ $totals['percentage'] }}%</h2>
        </div>
        @foreach ($statuses as $value => $label)
            <div class="card summary-card status-border-{{ $value }}">
                <p class="muted">{{ $label }}</p>
                <h2>{{ $totals['counts'][$value] }}</h2>
            </div>
        @endforeach
    </div>

    <h2 class="section-title">Ringkasan per rombel</h2>
    <div class="table-wrap">
        @if ($rows === [])
            <p class="empty">Tidak ada rombel yang dapat ditampilkan. Pastikan tahun ajaran dan pemetaan sudah diisi.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Rombel</th>
                        <th>Tahun Ajaran</th>
                        <th>Siswa</th>
                        @foreach ($statuses as $label)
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
                                <a href="{{ route('reports.school', ['month' => $month->format('Y-m'), 'rombel' => $row['rombel']->id, 'status' => $status]) }}">
                                    <strong>{{ $row['rombel']->name }}</strong>
                                </a>
                            </td>
                            <td>{{ $row['rombel']->academicYear?->name ?? '—' }}</td>
                            <td>{{ $row['students'] }}</td>
                            @foreach (array_keys($statuses) as $value)
                                <td>{{ $row['counts'][$value] }}</td>
                            @endforeach
                            <td>{{ $row['total'] }}</td>
                            <td><strong>{{ $row['percentage'] }}%</strong></td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="2">Total</th>
                        <th>{{ $totals['students'] }}</th>
                        @foreach (array_keys($statuses) as $value)
                            <th>{{ $totals['counts'][$value] }}</th>
                        @endforeach
                        <th>{{ $totals['total'] }}</th>
                        <th>{{ $totals['percentage'] }}%</th>
                    </tr>
                </tfoot>
            </table>
        @endif
    </div>

    @if ($status !== null)
        <h2 class="section-title">Rincian status {{ $statuses[$status] }}</h2>

        @if ($details->isEmpty())
            <div class="card">
                <p class="muted">Tidak ada absensi berstatus {{ $statuses[$status] }} pada filter ini.</p>
            </div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Rombel</th>
                            <th>Siswa</th>
                            <th>NISN</th>
                            <th>Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($details as $attendance)
                            <tr>
                                <td>{{ $attendance->date->format('d/m/Y') }}</td>
                                <td>{{ $attendance->rombel?->name ?? '—' }}</td>
                                <td>{{ $attendance->student?->name ?? '—' }}</td>
                                <td>{{ $attendance->student?->nisn ?? '—' }}</td>
                                <td>{{ $attendance->note ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @include('admin.master.partials.pagination', ['paginator' => $details])
        @endif
    @endif
@endsection
