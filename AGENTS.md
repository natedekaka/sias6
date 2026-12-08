# AGENTS.md — SIAS6

Aturan kerja untuk agent. Sebelum mengubah kode, baca:

1. `docs/STATUS.md` — fase aktif, yang sudah selesai, langkah berikutnya
   (maks 40 baris).
2. `docs/KONTRAK.md` — hanya bagian yang relevan; jangan baca ulang seluruh
   kontrak setiap fase.

## Tujuan

SIAS6 (Sistem Informasi Absensi Siswa) untuk SMA Negeri 6 Cimahi. Seluruh UI
dan pesan dalam Bahasa Indonesia.

## Stack & lokasi

- Lokal (utama): `~/Work/sias6`, Laravel 13 + Blade + SQLite.
- PHP 8.4 & Composer lewat Podman (`php:8.4-cli`, `composer:2`). **Jangan
  memasang PHP native**; gunakan wrapper di skill.
- Web lokal: `http://127.0.0.1:9341`.
- Server (nanti): `/home/exam/sias6`, MySQL 8, systemd user. Hanya setelah
  Fase 4 hijau dan diminta.

## Peran

`admin`, `guru_piket`, `wali_kelas`, `kepala_sekolah`. Satu role per user pada
fase awal; pemetaan wali kelas/guru piket ke rombel dibuat di Fase 2.
Otorisasi wajib dicek di server (middleware/Policy), bukan hanya menyembunyikan
menu.

## Perintah

```bash
cd ~/Work/skill-agent-laravel
./bin/status.sh
./bin/serve.sh sias6
./bin/stop.sh sias6
./bin/logs.sh sias6 --lines 50
./bin/artisan.sh sias6 migrate
./bin/artisan.sh sias6 db:seed
./bin/composer.sh sias6 require <paket>
./bin/test.sh sias6
```

## Aturan coding

1. Skema database hanya lewat migrasi baru; jangan mengedit migrasi yang sudah
   dijalankan. Data historis tidak dihapus (status nonaktif/soft delete).
2. Controller tipis; logika bisnis di `app/Services`; validasi di FormRequest;
   otorisasi di Policy/middleware.
3. Setiap akses data per-ID wajib dicek peran + kepemilikan (anti-IDOR).
4. Absensi nanti: satu baris per siswa + tanggal (unique), koreksi dicatat di
   tabel audit.
5. UI mobile-first; list wajib pagination, pencarian, dan empty state.
6. Validasi server-side dengan pesan Indonesia; jangan bocorkan stack trace.
7. `./bin/test.sh sias6` wajib hijau sebelum fase dinyatakan selesai.
8. Jangan menambah paket, queue, API, atau Redis tanpa kebutuhan nyata.
9. Setiap perubahan selesai diuji: commit dan **push ke `origin`** (GitHub
   `natedekaka/sias6`). Hook `post-commit` juga otomatis push; jangan biarkan
   ada commit tertinggal lokal.

## Fase & hemat token

- Prompt tiap fase sudah siap di
  `~/Work/skill-agent-laravel/prompts/sias6/` (fase 1–5).
- Kerjakan satu fase per sesi. Jangan lompat fase.
- Jangan menempel/membaca ulang kontrak penuh; cukup `docs/STATUS.md` + file
  tugas.
- Setiap akhir fase: perbarui `docs/STATUS.md` (timpa, maks 40 baris) dan
  commit dengan pesan `Fase N: ...`.

## Larangan

- Jangan deploy sebelum Fase 4 selesai dan diminta.
- Jangan menyentuh container/volume/database aplikasi lain.
- Jangan `podman system prune` atau migrasi destruktif tanpa backup + izin.
- Jangan commit `.env`, `vendor/`, `database/database.sqlite`, atau rahasia.
- Jangan menjalankan seed data demo di server produksi.
