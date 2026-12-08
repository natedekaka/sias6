@extends('layouts.app')

@section('title', $semester->exists ? 'Ubah Semester' : 'Tambah Semester')

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $semester->exists ? 'Ubah Semester' : 'Tambah Semester' }}</h1>
            <p class="muted">Gunakan nama Ganjil atau Genap.</p>
        </div>
        <a class="btn btn-ghost" href="{{ route('admin.semesters.index') }}">Kembali</a>
    </div>

    <div class="form-card">
        <form method="POST"
              action="{{ $semester->exists ? route('admin.semesters.update', $semester) : route('admin.semesters.store') }}">
            @csrf
            @if ($semester->exists)
                @method('PUT')
            @endif

            <label for="academic_year_id">Tahun ajaran</label>
            <select id="academic_year_id" name="academic_year_id" required>
                <option value="">— Pilih tahun ajaran —</option>
                @foreach ($academicYears as $year)
                    <option value="{{ $year->id }}" @selected((int) old('academic_year_id', $semester->academic_year_id) === $year->id)>
                        {{ $year->name }}{{ $year->is_active ? ' (aktif)' : '' }}
                    </option>
                @endforeach
            </select>
            @error('academic_year_id') <p class="field-error">{{ $message }}</p> @enderror

            <label for="name">Nama semester</label>
            <input id="name" type="text" name="name" value="{{ old('name', $semester->name) }}" placeholder="Ganjil" required>
            @error('name') <p class="field-error">{{ $message }}</p> @enderror

            <label class="checkbox">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $semester->is_active))>
                Jadikan semester aktif
            </label>

            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Simpan</button>
                <a class="btn btn-ghost" href="{{ route('admin.semesters.index') }}">Batal</a>
            </div>
        </form>
    </div>
@endsection
