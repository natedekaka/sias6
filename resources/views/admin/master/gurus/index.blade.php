@extends('layouts.app')

@section('title', 'Guru')

@section('content')
    <div class="page-head">
        <div>
            <h1>Akun Guru</h1>
            <p class="muted">Akun wali kelas dan guru piket. Pemetaan rombel dilakukan di menu Rombel.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('admin.gurus.create') }}">Tambah</a>
    </div>

    <form class="filter-bar" method="GET" action="{{ route('admin.gurus.index') }}">
        <div class="field grow">
            <label for="q">Cari</label>
            <input id="q" type="text" name="q" value="{{ request('q') }}" placeholder="Nama, NIP, atau email">
        </div>
        <div class="field">
            <label for="role">Peran</label>
            <select id="role" name="role">
                <option value="">Semua</option>
                @foreach ($teacherRoles as $value => $label)
                    <option value="{{ $value }}" @selected(request('role') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn btn-secondary" type="submit">Terapkan</button>
    </form>

    <div class="table-wrap">
        @if ($gurus->isEmpty())
            <p class="empty">Belum ada akun guru yang cocok.</p>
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
                    @foreach ($gurus as $guru)
                        <tr>
                            <td>{{ $guru->name }}</td>
                            <td>{{ $guru->nip ?? '—' }}</td>
                            <td>{{ $guru->email }}</td>
                            <td>{{ $guru->roleLabel() }}</td>
                            <td>{{ $guru->homeroom_rombels_count }}</td>
                            <td>{{ $guru->piket_rombels_count }}</td>
                            <td>
                                <span class="tag {{ $guru->is_active ? 'tag-aktif' : 'tag-nonaktif' }}">
                                    {{ $guru->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td>
                                <div class="table-actions">
                                    <a class="btn btn-ghost btn-sm" href="{{ route('admin.gurus.edit', $guru) }}">Ubah</a>
                                    <form method="POST" action="{{ route('admin.gurus.toggle', $guru) }}">
                                        @csrf
                                        <button class="btn btn-ghost btn-sm" type="submit">
                                            {{ $guru->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    @include('admin.master.partials.pagination', ['paginator' => $gurus])
@endsection
