@extends('layouts.app')

@section('title', $title)

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $title }}</h1>
            <p class="muted">{{ $description }}</p>
        </div>
        <span class="badge">{{ auth()->user()->roleLabel() }}</span>
    </div>

    @isset($stats)
        <div class="grid">
            @foreach ($stats as $label => $value)
                <div class="card">
                    <p class="muted">{{ $label }}</p>
                    <h2>{{ $value }}</h2>
                </div>
            @endforeach
        </div>

        <h2 class="section-title">Master data</h2>
        <div class="table-actions">
            <a class="btn btn-primary" href="{{ route('admin.students.index') }}">Kelola Siswa</a>
            <a class="btn btn-secondary" href="{{ route('admin.rombels.index') }}">Kelola Rombel</a>
            <a class="btn btn-secondary" href="{{ route('admin.students.import.create') }}">Import Excel</a>
        </div>
    @else
        <div class="grid">
            <div class="card">
                <h2>Selamat datang</h2>
                <p>{{ auth()->user()->name }}</p>
            </div>
            <div class="card">
                <h2>Fase 2 aktif</h2>
                <p>Master data dan import siswa sudah tersedia untuk administrator.</p>
            </div>
            <div class="card">
                <h2>Berikutnya</h2>
                <p>Absensi harian dan rekap akan ditambahkan pada fase berikutnya.</p>
            </div>
        </div>
    @endisset
@endsection
