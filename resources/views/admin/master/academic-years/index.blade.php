@extends('layouts.app')

@section('title', 'Tahun Ajaran')

@section('content')
    <div class="page-head">
        <div>
            <h1>Tahun Ajaran</h1>
            <p class="muted">Satu tahun ajaran aktif dipakai untuk absensi dan pemetaan rombel.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('admin.academic-years.create') }}">Tambah</a>
    </div>

    <div class="table-wrap">
        @if ($academicYears->isEmpty())
            <p class="empty">Belum ada tahun ajaran.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Periode</th>
                        <th>Semester</th>
                        <th>Rombel</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($academicYears as $year)
                        <tr>
                            <td><strong>{{ $year->name }}</strong></td>
                            <td>{{ $year->start_date->format('d/m/Y') }} – {{ $year->end_date->format('d/m/Y') }}</td>
                            <td>{{ $year->semesters_count }}</td>
                            <td>{{ $year->rombels_count }}</td>
                            <td>
                                @if ($year->is_active)
                                    <span class="tag tag-aktif">Aktif</span>
                                @else
                                    <span class="tag">Tidak aktif</span>
                                @endif
                            </td>
                            <td>
                                <div class="table-actions">
                                    <a class="btn btn-ghost btn-sm" href="{{ route('admin.academic-years.edit', $year) }}">Ubah</a>
                                    @unless ($year->is_active)
                                        <form method="POST" action="{{ route('admin.academic-years.activate', $year) }}">
                                            @csrf
                                            <button class="btn btn-secondary btn-sm" type="submit">Aktifkan</button>
                                        </form>
                                    @endunless
                                    <form method="POST" action="{{ route('admin.academic-years.destroy', $year) }}"
                                          onsubmit="return confirm('Hapus tahun ajaran ini?')">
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
