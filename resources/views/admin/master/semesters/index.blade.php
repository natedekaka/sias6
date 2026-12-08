@extends('layouts.app')

@section('title', 'Semester')

@section('content')
    <div class="page-head">
        <div>
            <h1>Semester</h1>
            <p class="muted">Semester ganjil/genap per tahun ajaran. Satu semester aktif dipakai untuk laporan.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('admin.semesters.create') }}">Tambah</a>
    </div>

    <div class="table-wrap">
        @if ($semesters->isEmpty())
            <p class="empty">Belum ada semester.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Tahun Ajaran</th>
                        <th>Semester</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($semesters as $semester)
                        <tr>
                            <td>{{ $semester->academicYear?->name ?? '—' }}</td>
                            <td><strong>{{ $semester->name }}</strong></td>
                            <td>
                                @if ($semester->is_active)
                                    <span class="tag tag-aktif">Aktif</span>
                                @else
                                    <span class="tag">Tidak aktif</span>
                                @endif
                            </td>
                            <td>
                                <div class="table-actions">
                                    <a class="btn btn-ghost btn-sm" href="{{ route('admin.semesters.edit', $semester) }}">Ubah</a>
                                    @unless ($semester->is_active)
                                        <form method="POST" action="{{ route('admin.semesters.activate', $semester) }}">
                                            @csrf
                                            <button class="btn btn-secondary btn-sm" type="submit">Aktifkan</button>
                                        </form>
                                    @endunless
                                    <form method="POST" action="{{ route('admin.semesters.destroy', $semester) }}"
                                          onsubmit="return confirm('Hapus semester ini?')">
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
