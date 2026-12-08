@extends('layouts.app')

@section('title', 'Absensi')

@section('content')
    <div class="page-head">
        <div>
            <h1>Absensi</h1>
            <p class="muted">Isi absensi hari ini atau lihat rekap rombel yang menjadi tanggung jawab Anda.</p>
        </div>
        <span class="badge">{{ $today->translatedFormat('l, d F Y') }}</span>
    </div>

    <div class="table-wrap">
        @if ($rombels->isEmpty())
            <p class="empty">Belum ada rombel yang dapat Anda akses.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Rombel</th>
                        <th>Tahun Ajaran</th>
                        <th>Siswa Aktif</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rombels as $rombel)
                        <tr>
                            <td><strong>{{ $rombel->name }}</strong></td>
                            <td>{{ $rombel->academicYear?->name ?? '—' }}</td>
                            <td>{{ $rombel->students_count }}</td>
                            <td>
                                <div class="table-actions">
                                    @if (auth()->user()->can('record', [$rombel, $today]))
                                        <a class="btn btn-primary btn-sm"
                                           href="{{ route('attendance.show', ['rombel' => $rombel, 'date' => $today->toDateString()]) }}">
                                            Isi Absensi
                                        </a>
                                    @endif
                                    <a class="btn btn-ghost btn-sm"
                                       href="{{ route('attendance.show', ['rombel' => $rombel, 'date' => $today->toDateString()]) }}">
                                        Lihat
                                    </a>
                                    <a class="btn btn-ghost btn-sm"
                                       href="{{ route('attendance.report.daily', ['rombel' => $rombel, 'date' => $today->toDateString()]) }}">
                                        Rekap Harian
                                    </a>
                                    <a class="btn btn-ghost btn-sm"
                                       href="{{ route('attendance.report.monthly', $rombel) }}">
                                        Rekap Bulanan
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <p class="hint-inline" style="margin-top: 0.75rem;">
        Guru piket dapat mengisi atau mengoreksi absensi kapan saja untuk hari ini
        dan maksimal 7 hari ke belakang. Tanggal masa depan, akhir pekan, dan hari
        libur tidak dapat diisi. Setiap koreksi tercatat di audit.
    </p>
@endsection
