@extends('layouts.app')

@section('title', 'Absensi')

@section('content')
    <div class="page-head">
        <div>
            <h1>Absensi</h1>
            <p class="muted">Isi absensi tanggal pilihan atau tandai semua rombel sekaligus bila perlu.</p>
        </div>
        <span class="badge">{{ $date->translatedFormat('l, d F Y') }}</span>
    </div>

    <form class="filter-bar" method="GET" action="{{ route('attendance.index') }}">
        <div class="field">
            <label for="date">Tanggal</label>
            <input id="date" type="date" name="date" value="{{ $date->toDateString() }}"
                   max="{{ $today->toDateString() }}"
                   @if (auth()->user()->role !== \App\Models\User::ROLE_ADMIN) min="{{ $today->subDays(7)->toDateString() }}" @endif>
        </div>
        <button class="btn btn-secondary" type="submit">@include('partials.icon', ['name' => 'search']) Tampilkan</button>
    </form>

    @if ($eligibleRombelsCount > 0)
        <div class="attendance-summary">
            <span><strong>{{ $date->translatedFormat('l, d F Y') }}</strong></span>
            <span>{{ $eligibleRombelsCount }} rombel dapat diisi</span>
            <span>{{ $eligibleUnrecordedCount }} siswa belum terabsen</span>
        </div>

        @if ($eligibleUnrecordedCount > 0)
            <form class="attendance-magic" method="POST" action="{{ route('attendance.presentAllRombels') }}"
                  onsubmit="return confirm('Tandai SEMUA siswa yang belum terabsen sebagai Hadir pada {{ $date->translatedFormat('l, d F Y') }} di {{ $eligibleRombelsCount }} rombel? Siswa yang sudah terabsen tidak akan diubah.')">
                @csrf
                <input type="hidden" name="date" value="{{ $date->toDateString() }}">
                <button class="btn btn-primary" type="submit">@include('partials.icon', ['name' => 'check']) Tandai Semua Hadir di Semua Rombel ({{ $eligibleUnrecordedCount }} siswa · {{ $eligibleRombelsCount }} rombel)</button>
            </form>
        @else
            <p class="hint-inline">@include('partials.icon', ['name' => 'check']) Semua siswa pada rombel yang dapat Anda isi sudah terabsen untuk tanggal ini.</p>
        @endif
    @endif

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
                        <th>Status Tanggal Ini</th>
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
                                @if ($rombel->students_count === 0)
                                    —
                                @elseif ($rombel->recorded_count >= $rombel->students_count)
                                    <span class="tag tag-aktif">Terabsen penuh</span>
                                @elseif ($rombel->recorded_count > 0)
                                    <span class="tag">Sebagian {{ $rombel->recorded_count }}/{{ $rombel->students_count }}</span>
                                @else
                                    <span class="tag tag-nonaktif">Belum diabsen</span>
                                @endif
                            </td>
                            <td>
                                <div class="table-actions">
                                    @if (auth()->user()->can('record', [$rombel, $date]))
                                        <a class="btn btn-primary btn-sm"
                                           href="{{ route('attendance.show', ['rombel' => $rombel, 'date' => $date->toDateString()]) }}">
                                            Isi Absensi
                                        </a>
                                    @endif
                                    <a class="btn btn-ghost btn-sm"
                                       href="{{ route('attendance.show', ['rombel' => $rombel, 'date' => $date->toDateString()]) }}">
                                        Lihat
                                    </a>
                                    <a class="btn btn-ghost btn-sm"
                                       href="{{ route('attendance.report.daily', ['rombel' => $rombel, 'date' => $date->toDateString()]) }}">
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
        dan maksimal 7 hari ke belakang dari tanggal pilihan. Tanggal masa depan, akhir pekan, dan hari
        libur tidak dapat diisi. Setiap koreksi tercatat di audit.
    </p>
@endsection
