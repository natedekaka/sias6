@extends('layouts.app')

@section('title', 'Absensi '.$rombel->name)

@section('content')
    <div class="page-head">
        <div>
            <h1>Absensi {{ $rombel->name }}</h1>
            <p class="muted">{{ $rombel->academicYear?->name }} &middot; {{ $date->translatedFormat('l, d F Y') }}</p>
        </div>
        <div class="table-actions">
            <a class="btn btn-ghost" href="{{ route('attendance.index') }}">Kembali</a>
            <a class="btn btn-ghost" href="{{ route('attendance.report.daily', ['rombel' => $rombel, 'date' => $date->toDateString()]) }}">Rekap Harian</a>
            <a class="btn btn-ghost" href="{{ route('attendance.report.monthly', $rombel) }}">Rekap Bulanan</a>
        </div>
    </div>

    <form class="filter-bar" method="GET" action="{{ route('attendance.show', $rombel) }}">
        <div class="field">
            <label for="date">Tanggal</label>
            <input id="date" type="date" name="date" value="{{ $date->toDateString() }}"
                   max="{{ now()->toDateString() }}"
                   @if (auth()->user()->role !== \App\Models\User::ROLE_ADMIN) min="{{ now()->subDays(7)->toDateString() }}" @endif>
        </div>
        <button class="btn btn-secondary" type="submit">Tampilkan</button>
    </form>

    <div class="quick-days">
        @foreach ($recentDays as $day)
            <a class="tag {{ $day['date']->isSameDay($date) ? 'tag-aktif' : '' }} {{ $day['school_day'] ? '' : 'tag-nonaktif' }}"
               href="{{ route('attendance.show', ['rombel' => $rombel, 'date' => $day['date']->toDateString()]) }}"
               title="{{ $day['school_day'] ? 'Hari sekolah' : 'Bukan hari sekolah' }}">
                {{ $day['date']->translatedFormat('D d/m') }}
            </a>
        @endforeach
    </div>

    @unless ($isSchoolDay)
        <div class="alert alert-error">Tanggal ini bukan hari sekolah (akhir pekan atau libur). Absensi tidak dapat diisi.</div>
    @endunless

    @if ($isSchoolDay && ! $canRecord)
        <div class="alert alert-error">
            Anda tidak dapat mengubah absensi ini. Guru piket hanya boleh mengisi rombel
            yang dipetakan, hari ini atau maksimal 7 hari ke belakang; wali kelas dan
            kepala sekolah hanya dapat membaca.
        </div>
    @endif

    @if ($students->isNotEmpty())
        <div class="attendance-summary">
            <span><strong>Terabsen {{ $recordedCount }}/{{ $students->count() }}</strong></span>
            @foreach ($statuses as $value => $label)
                <span>{{ $label }} {{ $statusCounts[$value] ?? 0 }}</span>
            @endforeach
            <span>Belum diabsen {{ $unrecordedCount }}</span>
        </div>

        @if ($canRecord && $isSchoolDay)
            @if ($unrecordedCount > 0)
                <form class="attendance-magic" method="POST" action="{{ route('attendance.presentAll', $rombel) }}">
                    @csrf
                    <input type="hidden" name="date" value="{{ $date->toDateString() }}">
                    <button class="btn btn-primary" type="submit">@include('partials.icon', ['name' => 'check']) Tandai Semua Hadir ({{ $unrecordedCount }} siswa)</button>
                </form>
            @else
                <p class="hint-inline">@include('partials.icon', ['name' => 'check']) Semua siswa sudah terabsen.</p>
            @endif
        @endif
    @endif

    <div class="table-wrap">
        @if ($students->isEmpty())
            <p class="empty">Belum ada siswa aktif di rombel ini.</p>
        @elseif ($canRecord)
            <form method="POST" action="{{ route('attendance.store', $rombel) }}">
                @csrf
                <input type="hidden" name="date" value="{{ $date->toDateString() }}">

                <table class="attendance-table">
                    <thead>
                        <tr>
                            <th>Siswa</th>
                            <th>Status</th>
                            <th>Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($students as $student)
                            @php($current = $attendances->get($student->id))
                            <tr>
                                <td>
                                    <strong>{{ $student->name }}</strong>
                                    <div class="hint-inline">{{ $student->nisn }}</div>
                                </td>
                                <td>
                                    <div class="status-options">
                                        @foreach ($statuses as $value => $label)
                                            <label class="status-pill">
                                                <input type="radio"
                                                       name="statuses[{{ $student->id }}]"
                                                       value="{{ $value }}"
                                                       @checked(old('statuses.'.$student->id, $current?->status ?? \App\Models\Attendance::STATUS_HADIR) === $value)>
                                                <span>{{ $label }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                    @error('statuses.'.$student->id) <p class="field-error">{{ $message }}</p> @enderror
                                </td>
                                <td>
                                    <input class="note-input" type="text" name="notes[{{ $student->id }}]"
                                           value="{{ old('notes.'.$student->id, $current?->note) }}"
                                           maxlength="255" placeholder="Opsional">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="form-actions" style="padding: 0.75rem 0.8rem;">
                    <button class="btn btn-primary" type="submit">Simpan Absensi</button>
                </div>
            </form>
        @else
            <table class="attendance-table">
                <thead>
                    <tr>
                        <th>Siswa</th>
                        <th>Status</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($students as $student)
                        @php($current = $attendances->get($student->id))
                        <tr>
                            <td>
                                <strong>{{ $student->name }}</strong>
                                <div class="hint-inline">{{ $student->nisn }}</div>
                            </td>
                            <td>
                                @if ($current)
                                    <span class="status-tag status-{{ $current->status }}">{{ $current->statusLabel() }}</span>
                                @else
                                    <span class="tag">Belum diabsen</span>
                                @endif
                            </td>
                            <td>{{ $current?->note ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
