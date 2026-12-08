@extends('layouts.app')

@section('title', 'Hari Libur')

@section('content')
    <div class="page-head">
        <div>
            <h1>Hari Libur</h1>
            <p class="muted">Tanggal libur tidak dihitung sebagai hari sekolah dan tidak dapat diisi absensinya.</p>
        </div>
    </div>

    <div class="form-card">
        <form method="POST" action="{{ route('admin.holidays.store') }}">
            @csrf
            <div class="form-grid two">
                <div>
                    <label for="date">Tanggal</label>
                    <input id="date" type="date" name="date" value="{{ old('date') }}" required>
                    @error('date') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="name">Keterangan</label>
                    <input id="name" type="text" name="name" value="{{ old('name') }}" placeholder="Hari Kemerdekaan" required>
                    @error('name') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Tambah Hari Libur</button>
            </div>
        </form>
    </div>

    <h2 class="section-title">Daftar hari libur</h2>
    <div class="table-wrap">
        @if ($holidays->isEmpty())
            <p class="empty">Belum ada hari libur yang dicatat.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Keterangan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($holidays as $holiday)
                        <tr>
                            <td>{{ $holiday->date->translatedFormat('l, d F Y') }}</td>
                            <td>{{ $holiday->name }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.holidays.destroy', $holiday) }}"
                                      onsubmit="return confirm('Hapus hari libur ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
