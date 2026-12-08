@extends('layouts.app')

@section('title', 'Siswa')

@section('content')
    <div class="page-head">
        <div>
            <h1>Siswa</h1>
            <p class="muted">Data siswa dan penempatan rombel per tahun ajaran.</p>
        </div>
        <div class="table-actions">
            <a class="btn btn-secondary" href="{{ route('admin.students.import.create') }}">Import Excel</a>
            <a class="btn btn-primary" href="{{ route('admin.students.create') }}">Tambah</a>
        </div>
    </div>

    <form class="filter-bar" method="GET" action="{{ route('admin.students.index') }}">
        <div class="field grow">
            <label for="q">Cari</label>
            <input id="q" type="text" name="q" value="{{ request('q') }}" placeholder="NISN atau nama">
        </div>
        <div class="field">
            <label for="rombel_id">Rombel</label>
            <select id="rombel_id" name="rombel_id">
                <option value="">Semua</option>
                @foreach ($rombels->groupBy('academic_year_id') as $group)
                    <optgroup label="{{ $group->first()->academicYear?->name }}">
                        @foreach ($group as $rombel)
                            <option value="{{ $rombel->id }}" @selected(request()->integer('rombel_id') === $rombel->id)>
                                {{ $rombel->name }}
                            </option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">Semua</option>
                <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
            </select>
        </div>
        <button class="btn btn-secondary" type="submit">Terapkan</button>
    </form>

    <div class="table-wrap">
        @if ($students->isEmpty())
            <p class="empty">Tidak ada siswa yang cocok.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>NISN</th>
                        <th>Nama</th>
                        <th>Rombel terakhir</th>
                        <th>L/P</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($students as $student)
                        @php($latestRombel = $student->rombels->sortByDesc('academic_year_id')->first())
                        <tr>
                            <td>{{ $student->nisn }}</td>
                            <td>{{ $student->name }}</td>
                            <td>
                                @if ($latestRombel)
                                    {{ $latestRombel->name }}
                                    <div class="hint-inline">{{ $latestRombel->academicYear?->name }}</div>
                                @else
                                    <span class="muted">Belum ada</span>
                                @endif
                            </td>
                            <td>{{ $student->gender }}</td>
                            <td>
                                <span class="tag {{ $student->is_active ? 'tag-aktif' : 'tag-nonaktif' }}">
                                    {{ $student->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td>
                                <div class="table-actions">
                                    <a class="btn btn-ghost btn-sm" href="{{ route('admin.students.edit', $student) }}">Ubah</a>
                                    <form method="POST" action="{{ route('admin.students.toggle', $student) }}">
                                        @csrf
                                        <button class="btn btn-ghost btn-sm" type="submit">
                                            {{ $student->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    @include('admin.master.partials.pagination', ['paginator' => $students])
@endsection
