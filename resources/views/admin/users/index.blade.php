@extends('layouts.app')

@section('title', 'Pengguna')

@section('content')
    <div class="page-head">
        <div>
            <h1>Akun Pengguna</h1>
            <p class="muted">Kelola akun keempat peran: admin, guru piket, wali kelas, kepala sekolah. Penugasan rombel diatur di form ini.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('admin.users.create') }}">@include('partials.icon', ['name' => 'plus']) Tambah</a>
    </div>

    <form class="filter-bar" method="GET" action="{{ route('admin.users.index') }}">
        <div class="field grow">
            <label for="q">Cari</label>
            <input id="q" type="text" name="q" value="{{ request('q') }}" placeholder="Nama, NIP, atau email">
        </div>
        <div class="field">
            <label for="role">Peran</label>
            <select id="role" name="role">
                <option value="">Semua</option>
                @foreach ($roles as $value => $label)
                    <option value="{{ $value }}" @selected(request('role') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn btn-secondary" type="submit">@include('partials.icon', ['name' => 'search']) Terapkan</button>
    </form>

    <div class="table-wrap">
        @if ($users->isEmpty())
            <p class="empty">Belum ada akun pengguna yang cocok.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>NIP</th>
                        <th>Email</th>
                        <th>Peran</th>
                        <th>Wali</th>
                        <th>Piket</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $pengguna)
                        <tr>
                            <td>{{ $pengguna->name }}</td>
                            <td>{{ $pengguna->nip ?? '—' }}</td>
                            <td>{{ $pengguna->email }}</td>
                            <td>{{ $pengguna->roleLabel() }}</td>
                            <td>{{ $pengguna->homeroom_rombels_count }}</td>
                            <td>{{ $pengguna->piket_rombels_count }}</td>
                            <td>
                                <span class="tag {{ $pengguna->is_active ? 'tag-aktif' : 'tag-nonaktif' }}">
                                    {{ $pengguna->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td>
                                <div class="table-actions">
                                    <a class="btn btn-ghost btn-sm" href="{{ route('admin.users.edit', $pengguna) }}">Ubah</a>
                                    <form method="POST" action="{{ route('admin.users.toggle', $pengguna) }}">
                                        @csrf
                                        <button class="btn btn-ghost btn-sm" type="submit">
                                            {{ $pengguna->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.users.destroy', $pengguna) }}"
                                          onsubmit="return confirm('Hapus permanen akun ini? Akun yang sudah dipakai mencatat absensi tidak bisa dihapus, cukup dinonaktifkan.')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-ghost btn-sm" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    @include('admin.master.partials.pagination', ['paginator' => $users])
@endsection
