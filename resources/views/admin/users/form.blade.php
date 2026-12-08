@extends('layouts.app')

@section('title', $user->exists ? 'Ubah Pengguna' : 'Tambah Pengguna')

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $user->exists ? 'Ubah Akun Pengguna' : 'Tambah Akun Pengguna' }}</h1>
            <p class="muted">Satu akun hanya memiliki satu peran. Penugasan rombel hanya untuk wali kelas dan guru piket.</p>
        </div>
        <a class="btn btn-ghost" href="{{ route('admin.users.index') }}">Kembali</a>
    </div>

    <div class="form-card">
        <form method="POST"
              action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}">
            @csrf
            @if ($user->exists)
                @method('PUT')
            @endif

            <label for="name">Nama lengkap</label>
            <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required>
            @error('name') <p class="field-error">{{ $message }}</p> @enderror

            <div class="form-grid two">
                <div>
                    <label for="nip">NIP (opsional)</label>
                    <input id="nip" type="text" name="nip" value="{{ old('nip', $user->nip) }}">
                    @error('nip') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="role">Peran</label>
                    <select id="role" name="role" required>
                        @foreach ($roles as $value => $label)
                            <option value="{{ $value }}" @selected(old('role', $user->role ?: \App\Models\User::ROLE_GURU_PIKET) === $value)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                    @error('role') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required>
            @error('email') <p class="field-error">{{ $message }}</p> @enderror

            <div class="form-grid two">
                <div>
                    <label for="password">Password {{ $user->exists ? '(kosongkan bila tidak diubah)' : '' }}</label>
                    <input id="password" type="password" name="password" autocomplete="new-password" @required(! $user->exists)>
                    @error('password') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="password_confirmation">Ulangi password</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" @required(! $user->exists)>
                </div>
            </div>

            <div data-role-section="wali_kelas">
                <label for="homeroom_rombel_id">Rombel yang dibina (wali kelas)</label>
                <select id="homeroom_rombel_id" name="homeroom_rombel_id">
                    <option value="">— Pilih rombel —</option>
                    @foreach ($rombels as $rombel)
                        <option value="{{ $rombel->id }}" @selected((string) old('homeroom_rombel_id', $selectedHomeroomId) === (string) $rombel->id)>
                            {{ $rombel->label() }}
                        </option>
                    @endforeach
                </select>
                @error('homeroom_rombel_id') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div data-role-section="guru_piket">
                <span class="field-label">Rombel tugas piket</span>
                <label class="checkbox">
                    <input type="checkbox" data-piket-select-all>
                    Pilih semua rombel
                </label>
                @forelse ($rombels as $rombel)
                    <label class="checkbox">
                        <input type="checkbox" name="piket_rombel_ids[]" value="{{ $rombel->id }}"
                               @checked(in_array($rombel->id, array_map('intval', (array) old('piket_rombel_ids', $selectedPiketIds)), true))>
                        {{ $rombel->label() }}
                    </label>
                @empty
                    <p class="hint">Belum ada rombel pada tahun ajaran aktif.</p>
                @endforelse
                @error('piket_rombel_ids') <p class="field-error">{{ $message }}</p> @enderror
                @error('piket_rombel_ids.*') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <label class="checkbox">
                <input type="checkbox" name="is_active" value="1"
                       @checked(old('is_active', $user->exists ? $user->is_active : true))>
                Akun aktif
            </label>

            <div class="form-actions">
                <button class="btn btn-primary" type="submit">@include('partials.icon', ['name' => 'check']) Simpan</button>
                <a class="btn btn-ghost" href="{{ route('admin.users.index') }}">Batal</a>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            var role = document.getElementById('role');
            if (!role) return;
            function sync() {
                document.querySelectorAll('[data-role-section]').forEach(function (el) {
                    el.hidden = el.dataset.roleSection !== role.value;
                });
            }
            role.addEventListener('change', sync);
            sync();

            var selectAll = document.querySelector('[data-piket-select-all]');
            var boxes = Array.prototype.slice.call(
                document.querySelectorAll('input[name="piket_rombel_ids[]"]')
            );
            if (selectAll && boxes.length) {
                function syncSelectAll() {
                    var checked = boxes.filter(function (box) { return box.checked; }).length;
                    selectAll.checked = checked === boxes.length;
                    selectAll.indeterminate = checked > 0 && checked < boxes.length;
                }
                selectAll.addEventListener('change', function () {
                    boxes.forEach(function (box) { box.checked = selectAll.checked; });
                    syncSelectAll();
                });
                boxes.forEach(function (box) {
                    box.addEventListener('change', syncSelectAll);
                });
                syncSelectAll();
            }
        })();
    </script>
@endpush
