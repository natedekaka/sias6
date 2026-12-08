@extends('layouts.app')

@section('title', 'Rombel '.$rombel->name)

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $rombel->name }}</h1>
            <p class="muted">Tingkat {{ $rombel->level }} &middot; {{ $rombel->academicYear?->name }}</p>
        </div>
        <div class="table-actions">
            <a class="btn btn-ghost" href="{{ route('admin.rombels.index') }}">Kembali</a>
            <a class="btn btn-primary" href="{{ route('admin.rombels.edit', $rombel) }}">Ubah</a>
        </div>
    </div>

    <div class="card">
        <div class="meta">
            <span>Wali kelas: <strong>{{ $rombel->homeroomTeacher?->name ?? 'Belum ditetapkan' }}</strong></span>
            <span>Guru piket:
                <strong>{{ $rombel->piketTeachers->pluck('name')->join(', ') ?: 'Belum ditetapkan' }}</strong>
            </span>
            <span>Jumlah siswa: <strong>{{ $students->count() }}</strong></span>
        </div>
    </div>

    <h2 class="section-title">Siswa di rombel ini</h2>

    <div class="table-wrap">
        @if ($students->isEmpty())
            <p class="empty">Belum ada siswa di rombel ini. Tambahkan lewat menu Siswa.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>NISN</th>
                        <th>Nama</th>
                        <th>Jenis Kelamin</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($students as $student)
                        <tr>
                            <td>{{ $student->nisn }}</td>
                            <td>{{ $student->name }}</td>
                            <td>{{ $student->genderLabel() }}</td>
                            <td>
                                <span class="tag {{ $student->is_active ? 'tag-aktif' : 'tag-nonaktif' }}">
                                    {{ $student->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td><a class="btn btn-ghost btn-sm" href="{{ route('admin.students.edit', $student) }}">Ubah</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
