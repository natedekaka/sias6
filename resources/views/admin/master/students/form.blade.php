@extends('layouts.app')

@section('title', $student->exists ? 'Ubah Siswa' : 'Tambah Siswa')

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $student->exists ? 'Ubah Siswa' : 'Tambah Siswa' }}</h1>
            <p class="muted">Satu siswa hanya menempati satu rombel per tahun ajaran.</p>
        </div>
        <a class="btn btn-ghost" href="{{ route('admin.students.index') }}">Kembali</a>
    </div>

    @php
        $currentRombelId = $student->exists
            ? $student->rombels->sortByDesc('academic_year_id')->first()?->id
            : null;
    @endphp

    <div class="form-card">
        <form method="POST"
              action="{{ $student->exists ? route('admin.students.update', $student) : route('admin.students.store') }}">
            @csrf
            @if ($student->exists)
                @method('PUT')
            @endif

            <div class="form-grid two">
                <div>
                    <label for="nisn">NISN</label>
                    <input id="nisn" type="text" name="nisn" value="{{ old('nisn', $student->nisn) }}" required>
                    @error('nisn') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="gender">Jenis kelamin</label>
                    <select id="gender" name="gender" required>
                        <option value="">— Pilih —</option>
                        @foreach (\App\Models\Student::GENDERS as $value => $label)
                            <option value="{{ $value }}" @selected(old('gender', $student->gender) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('gender') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <label for="name">Nama lengkap</label>
            <input id="name" type="text" name="name" value="{{ old('name', $student->name) }}" required>
            @error('name') <p class="field-error">{{ $message }}</p> @enderror

            <label for="rombel_id">Rombel</label>
            <select id="rombel_id" name="rombel_id">
                <option value="">— Belum ditempatkan —</option>
                @foreach ($rombels->groupBy('academic_year_id') as $group)
                    <optgroup label="{{ $group->first()->academicYear?->name }}">
                        @foreach ($group as $rombel)
                            <option value="{{ $rombel->id }}" @selected((int) old('rombel_id', $currentRombelId) === $rombel->id)>
                                {{ $rombel->name }}
                            </option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
            @error('rombel_id') <p class="field-error">{{ $message }}</p> @enderror
            <p class="hint-inline">Memilih rombel pada tahun ajaran yang sama akan memindahkan siswa dari rombel lama.</p>

            <label class="checkbox">
                <input type="checkbox" name="is_active" value="1"
                       @checked(old('is_active', $student->exists ? $student->is_active : true))>
                Siswa aktif
            </label>

            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Simpan</button>
                <a class="btn btn-ghost" href="{{ route('admin.students.index') }}">Batal</a>
            </div>
        </form>
    </div>
@endsection
