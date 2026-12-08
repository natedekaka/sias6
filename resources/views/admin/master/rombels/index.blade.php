@extends('layouts.app')

@section('title', 'Rombel')

@section('content')
    <div class="page-head">
        <div>
            <h1>Rombel</h1>
            <p class="muted">Kelas per tahun ajaran beserta wali kelas dan guru piket.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('admin.rombels.create') }}">Tambah</a>
    </div>

    <form class="filter-bar" method="GET" action="{{ route('admin.rombels.index') }}">
        <div class="field">
            <label for="academic_year_id">Tahun ajaran</label>
            <select id="academic_year_id" name="academic_year_id">
                <option value="all" @selected($showAll)>Semua tahun</option>
                @foreach ($academicYears as $year)
                    <option value="{{ $year->id }}" @selected(! $showAll && $selectedYearId === $year->id)>
                        {{ $year->name }}{{ $year->is_active ? ' (aktif)' : '' }}
                    </option>
                @endforeach
            </select>
        </div>
        <button class="btn btn-secondary" type="submit">Tampilkan</button>
    </form>

    <div class="table-wrap">
        @if ($rombels->isEmpty())
            <p class="empty">Belum ada rombel untuk filter ini.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Rombel</th>
                        <th>Tingkat</th>
                        <th>Wali Kelas</th>
                        <th>Guru Piket</th>
                        <th>Siswa</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rombels as $rombel)
                        <tr>
                            <td>
                                <a href="{{ route('admin.rombels.show', $rombel) }}"><strong>{{ $rombel->name }}</strong></a>
                                <div class="hint-inline">{{ $rombel->academicYear?->name }}</div>
                            </td>
                            <td>{{ $rombel->level }}</td>
                            <td>{{ $rombel->homeroomTeacher?->name ?? '—' }}</td>
                            <td>{{ $rombel->piket_teachers_count }}</td>
                            <td>{{ $rombel->students_count }}</td>
                            <td>
                                <div class="table-actions">
                                    <a class="btn btn-ghost btn-sm" href="{{ route('admin.rombels.show', $rombel) }}">Detail</a>
                                    <a class="btn btn-ghost btn-sm" href="{{ route('admin.rombels.edit', $rombel) }}">Ubah</a>
                                    <form method="POST" action="{{ route('admin.rombels.destroy', $rombel) }}"
                                          onsubmit="return confirm('Hapus rombel ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
