@extends('layouts.app')

@section('title', $academicYear->exists ? 'Ubah Tahun Ajaran' : 'Tambah Tahun Ajaran')

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $academicYear->exists ? 'Ubah Tahun Ajaran' : 'Tambah Tahun Ajaran' }}</h1>
            <p class="muted">Contoh nama: 2026/2027. Mengaktifkan tahun ini akan menonaktifkan yang lain.</p>
        </div>
        <a class="btn btn-ghost" href="{{ route('admin.academic-years.index') }}">Kembali</a>
    </div>

    <div class="form-card">
        <form method="POST"
              action="{{ $academicYear->exists ? route('admin.academic-years.update', $academicYear) : route('admin.academic-years.store') }}">
            @csrf
            @if ($academicYear->exists)
                @method('PUT')
            @endif

            <label for="name">Nama tahun ajaran</label>
            <input id="name" type="text" name="name" value="{{ old('name', $academicYear->name) }}" required>
            @error('name') <p class="field-error">{{ $message }}</p> @enderror

            <div class="form-grid two">
                <div>
                    <label for="start_date">Tanggal mulai</label>
                    <input id="start_date" type="date" name="start_date"
                           value="{{ old('start_date', $academicYear->start_date?->format('Y-m-d')) }}" required>
                    @error('start_date') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="end_date">Tanggal selesai</label>
                    <input id="end_date" type="date" name="end_date"
                           value="{{ old('end_date', $academicYear->end_date?->format('Y-m-d')) }}" required>
                    @error('end_date') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <label class="checkbox">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $academicYear->is_active))>
                Jadikan tahun ajaran aktif
            </label>

            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Simpan</button>
                <a class="btn btn-ghost" href="{{ route('admin.academic-years.index') }}">Batal</a>
            </div>
        </form>
    </div>
@endsection
