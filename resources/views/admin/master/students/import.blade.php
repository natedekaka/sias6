@extends('layouts.app')

@section('title', 'Import Siswa')

@section('content')
    <div class="page-head">
        <div>
            <h1>Import Siswa dari Excel</h1>
            <p class="muted">Kolom: NISN, Nama, Kelas, Jenis Kelamin. Baris yang salah dilaporkan tanpa membatalkan baris lain.</p>
        </div>
        <a class="btn btn-ghost" href="{{ route('admin.students.index') }}">Kembali</a>
    </div>

    @if (! $activeYear)
        <div class="alert alert-error">
            Belum ada tahun ajaran aktif. Aktifkan tahun ajaran dulu di menu Tahun Ajaran.
        </div>
    @else
        <div class="card">
            <p>
                Tahun ajaran aktif: <strong>{{ $activeYear->name }}</strong>.
                Rombel yang tersedia:
                @forelse ($rombels as $rombel)
                    <span class="tag">{{ $rombel->name }}</span>
                @empty
                    <span class="muted">belum ada rombel</span>
                @endforelse
            </p>
        </div>
    @endif

    <div class="form-card" style="margin-top: 1rem;">
        <div class="table-actions" style="margin-bottom: 0.75rem;">
            <a class="btn btn-secondary" href="{{ route('admin.students.import.template') }}">Unduh Template</a>
        </div>

        <form method="POST" action="{{ route('admin.students.import.store') }}" enctype="multipart/form-data">
            @csrf
            <label for="file">File Excel (.xlsx)</label>
            <input id="file" type="file" name="file" accept=".xlsx" required>
            @error('file') <p class="field-error">{{ $message }}</p> @enderror

            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Proses Import</button>
            </div>
        </form>
    </div>

    @if ($result)
        <h2 class="section-title">Hasil import</h2>

        <div class="card">
            <div class="meta">
                <span>Berhasil: <strong>{{ $result['imported'] }}</strong></span>
                <span>Gagal: <strong>{{ $result['failed'] }}</strong></span>
            </div>

            @if (! empty($result['errors']))
                <ul class="error-list">
                    @foreach ($result['errors'] as $error)
                        <li>
                            Baris {{ $error['row'] }}
                            @if ($error['nisn'] !== '')
                                (NISN {{ $error['nisn'] }})
                            @endif
                            : {{ $error['message'] }}
                        </li>
                    @endforeach
                </ul>

                @if (! empty($result['truncated']))
                    <p class="hint-inline">Sebagian error tidak ditampilkan. Perbaiki file lalu ulangi import.</p>
                @endif
            @endif
        </div>
    @endif
@endsection
