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

    <section class="report-charts" aria-label="Grafik rekap sekolah">
        <div class="card">
            <h2>Komposisi Status</h2>
            @if ($totals['total'] > 0)
                <div class="status-stack" role="img" aria-label="Diagram komposisi status absensi bulan ini">
                    @foreach ($statuses as $value => $label)
                        @if ($totals['counts'][$value] > 0)
                            <span class="status-segment status-{{ $value }}"
                                  style="width: {{ number_format($totals['counts'][$value] / $totals['total'] * 100, 2, '.', '') }}%"
                                  title="{{ $label }}: {{ $totals['counts'][$value] }} ({{ round($totals['counts'][$value] / $totals['total'] * 100) }}%)"></span>
                        @endif
                    @endforeach
                </div>
                <ul class="chart-legend">
                    @foreach ($statuses as $value => $label)
                        <li>
                            <span class="chart-dot status-{{ $value }}" aria-hidden="true"></span>
                            {{ $label }} <strong>{{ $totals['counts'][$value] }}</strong>
                            ({{ $totals['total'] ? round($totals['counts'][$value] / $totals['total'] * 100) : 0 }}%)
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="empty">Belum ada data tercatat pada bulan ini.</p>
            @endif
        </div>

        <div class="card">
            <h2>Kehadiran Harian</h2>
            @if ($dailyTrend !== [])
                @php($chartWidth = max(560, count($dailyTrend) * 44))
                <div class="chart-scroll">
                    <svg class="daily-chart-svg" viewBox="0 0 {{ $chartWidth }} 165" role="img" aria-label="Grafik batang persentase kehadiran harian bulan ini">
                        <title>Persentase kehadiran per hari tercatat</title>
                        <line class="chart-axis" x1="10" x2="{{ $chartWidth - 10 }}" y1="130" y2="130" stroke-width="1" />
                        @foreach ($dailyTrend as $index => $day)
                            @php($slot = ($chartWidth - 20) / count($dailyTrend))
                            @php($x = 10 + $index * $slot + ($slot - 24) / 2)
                            @php($y = 130 - $day['percentage'])
                            <rect class="daily-bar-rect" x="{{ number_format($x, 2, '.', '') }}" y="{{ $y }}" width="24" height="{{ $day['percentage'] }}" rx="4">
                                <title>{{ $day['date']->translatedFormat('d F Y') }}: {{ $day['present'] }}/{{ $day['recorded'] }} hadir ({{ $day['percentage'] }}%)</title>
                            </rect>
                            <text x="{{ number_format($x + 12, 2, '.', '') }}" y="{{ $y - 6 }}" text-anchor="middle">{{ $day['percentage'] }}%</text>
                            <text x="{{ number_format($x + 12, 2, '.', '') }}" y="148" text-anchor="middle">{{ $day['date']->format('d/m') }}</text>
                        @endforeach
                    </svg>
                </div>
                <p class="hint-inline">Hanya tanggal tercatat yang digambar.</p>
            @else
                <p class="empty">Belum ada data tercatat pada bulan ini.</p>
            @endif
        </div>
    </section>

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
