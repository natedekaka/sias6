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

    <div class="grid">
        <div class="card">
            <h2>Selamat datang</h2>
            <p>{{ auth()->user()->name }}</p>
        </div>
        <div class="card">
            <h2>Fase 1 aktif</h2>
            <p>Fondasi autentikasi, peran, dan layout sudah berjalan.</p>
        </div>
        <div class="card">
            <h2>Berikutnya</h2>
            <p>Master data dan absensi harian akan ditambahkan pada fase berikutnya.</p>
        </div>
    </div>
@endsection
