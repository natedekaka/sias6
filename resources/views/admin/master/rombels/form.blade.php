@extends('layouts.app')

@section('title', $rombel->exists ? 'Ubah Rombel' : 'Tambah Rombel')

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $rombel->exists ? 'Ubah Rombel' : 'Tambah Rombel' }}</h1>
            <p class="muted">Wali kelas dan guru piket harus memiliki akun guru yang aktif.</p>
        </div>
        <a class="btn btn-ghost" href="{{ route('admin.rombels.index') }}">Kembali</a>
    </div>

    <div class="form-card">
        <form method="POST"
              action="{{ $rombel->exists ? route('admin.rombels.update', $rombel) : route('admin.rombels.store') }}">
            @csrf
            @if ($rombel->exists)
                @method('PUT')
            @endif

            <div class="form-grid two">
                <div>
                    <label for="academic_year_id">Tahun ajaran</label>
                    <select id="academic_year_id" name="academic_year_id" required>
                        <option value="">— Pilih —</option>
                        @foreach ($academicYears as $year)
                            <option value="{{ $year->id }}" @selected((int) old('academic_year_id', $rombel->academic_year_id) === $year->id)>
                                {{ $year->name }}{{ $year->is_active ? ' (aktif)' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('academic_year_id') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="level">Tingkat</label>
                    <select id="level" name="level" required>
                        @foreach (\App\Models\Rombel::LEVELS as $level)
                            <option value="{{ $level }}" @selected(old('level', $rombel->level) === $level)>{{ $level }}</option>
                        @endforeach
                    </select>
                    @error('level') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <label for="name">Nama rombel</label>
            <input id="name" type="text" name="name" value="{{ old('name', $rombel->name) }}" placeholder="X-1" required>
            @error('name') <p class="field-error">{{ $message }}</p> @enderror

            <label for="homeroom_teacher_id">Wali kelas</label>
            <select id="homeroom_teacher_id" name="homeroom_teacher_id">
                <option value="">— Belum ditetapkan —</option>
                @foreach ($waliKelas as $guru)
                    <option value="{{ $guru->id }}" @selected((int) old('homeroom_teacher_id', $rombel->homeroom_teacher_id) === $guru->id)>
                        {{ $guru->name }}{{ $guru->nip ? ' — '.$guru->nip : '' }}
                    </option>
                @endforeach
            </select>
            @error('homeroom_teacher_id') <p class="field-error">{{ $message }}</p> @enderror

            <label>Guru piket</label>
            @if ($guruPiket->isEmpty())
                <p class="hint-inline">Belum ada akun guru piket aktif. Tambahkan lewat menu Guru.</p>
            @else
                @php
                    $selectedPiket = old('piket_ids', $rombel->exists ? $rombel->piketTeachers->pluck('id')->all() : []);
                @endphp
                @foreach ($guruPiket as $guru)
                    <label class="checkbox">
                        <input type="checkbox" name="piket_ids[]" value="{{ $guru->id }}"
                               @checked(in_array($guru->id, array_map('intval', (array) $selectedPiket), true))>
                        {{ $guru->name }}
                    </label>
                @endforeach
            @endif
            @error('piket_ids') <p class="field-error">{{ $message }}</p> @enderror
            @error('piket_ids.*') <p class="field-error">{{ $message }}</p> @enderror

            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Simpan</button>
                <a class="btn btn-ghost" href="{{ route('admin.rombels.index') }}">Batal</a>
            </div>
        </form>
    </div>
@endsection
