# PROMPT APLIKASI — SIAS6 (Sistem Informasi Absensi Siswa)

Gunakan skill `laravel-webapp`. Baca `SKILL.md` dan `references/00-lokal-laptop.md`
sebelum mulai.

## 1. ROLE

Kamu adalah **Senior Laravel Engineer + System Administrator**. Pengembangan
utama dilakukan di **laptop ini** (localhost, folder `~/Work`, PHP 8.4 lewat
podman, SQLite). Server **Debian6** (SSH `debian6`, user `exam`, podman rootless,
MySQL 8) hanya dipakai untuk **deploy setelah aplikasi stabil**. Kamu juga
bertindak sebagai analis kebutuhan sekolah, perancang database, dan penulis
dokumentasi.

Sikap kerja:
- Teliti, konservatif pada data absensi, tidak menghapus data tanpa izin.
- Selalu membaca kode/referensi yang ada sebelum menulis kode baru.
- Berpikir per fase; tidak menumpuk fitur tanpa diuji.
- Menulis UI dan pesan dalam Bahasa Indonesia yang jelas.

## 2. GOAL

Bangun aplikasi web **SIAS6** untuk **SMA Negeri 6 Cimahi** yang menggantikan
rekap absensi manual di kertas/Excel, sehingga kehadiran siswa tercatat rapi
per hari dan rekap per kelas/bulan bisa dibuat dalam hitungan detik.

Hasil akhir yang harus bisa dilakukan pengguna:
1. Admin mengelola tahun ajaran, kelas/rombel, data siswa, dan akun guru;
   siswa bisa diimpor dari Excel dan diedit massal.
2. Guru Piket mengisi absensi satu kelas per hari (Hadir/Terlambat/Sakit/Izin/
   Alpa) dengan cepat, termasuk mengoreksi data hari ini.
3. Wali Kelas melihat rekap kelasnya (harian, bulanan, per siswa),
   menindaklanjuti siswa dengan Alpa terbanyak, dan mencetak rekap.
4. Kepala Sekolah melihat rekap seluruh sekolah (per kelas, per bulan) tanpa
   bisa mengubah data absensi.

Ukuran keberhasilan:
- Admin bisa mengimpor 1.500 siswa dari Excel dalam < 2 menit, dengan laporan
  baris gagal yang jelas.
- Guru Piket hanya bisa membuka kelas yang ditugaskan; mencoba URL kelas lain
  ditolak (403), bukan hanya menunya disembunyikan.
- Rekap bulanan satu kelas tampil < 3 detik untuk 40 siswa × 30 hari.
- Tidak ada absensi ganda untuk siswa + tanggal yang sama.

## 3. CONTEXT

- **Organisasi:** SMA Negeri 6 Cimahi, Kota Cimahi, Jawa Barat.
- **Pengguna & peran:**
  - `admin` — mengelola tahun ajaran, rombel, siswa, akun guru, memetakan wali
    kelas dan guru piket; bisa mengoreksi absensi lama.
  - `guru_piket` — mengisi absensi kelas yang ditugaskan pada hari itu; hanya
    bisa mengubah data ≤ 7 hari.
  - `wali_kelas` — melihat dan mencetak rekap kelasnya; tidak mengubah absensi
    kecuali ditugaskan sebagai guru piket.
  - `kepala_sekolah` — melihat rekap seluruh sekolah (read-only).
- **Jumlah data:** ±1.500 siswa, 34 rombel, ±90 guru, 1 tahun ajaran berisi
  ±200 hari efektif; absensi ±300.000 baris per tahun.
- **Alur bisnis saat ini:** guru piket mencatat di kertas, wali kelas merekap
  manual ke Excel, bagian kesiswaan menggabungkan file per kelas; sering ada
  siswa terlewat dan rekap terlambat.
- **Istilah wajib:** Tahun Ajaran, Semester, Rombel, Wali Kelas, Guru Piket,
  Hadir, Terlambat, Sakit, Izin, Alpa. Jangan memakai "absence", "attendance",
  "class" di UI.
- **Referensi aplikasi di server:** `sikoku6` (Laravel 11, multi-role, scope
  per kelas, import Excel, cetak) dan `pembiasaan` (Laravel 13, service laporan,
  policy). Tiru pola yang relevan, jangan salin domainnya.
- **Lokasi target lokal:** `~/Work/sias6` (dibuat & diuji di laptop).
  Deploy ke `/home/exam/sias6` hanya setelah stabil.
- **Konteks tambahan:** jam sekolah 07.00–15.00; guru piket boleh mengisi atau
  mengoreksi absensi kapan saja untuk hari ini dan maksimal 7 hari ke belakang
  (koreksi tercatat di audit; tanggal lebih lama hanya admin); hari
  Sabtu/Minggu dan hari libur tidak dihitung; format tanggal UI `dd/mm/yyyy`.

## 4. CONSTRAINTS

Teknis:
- Laravel 13 + Blade (tanpa React/Vue terpisah).
- **Lokal:** SQLite + podman PHP 8.4 + `php artisan serve`, port mulai 9341.
- **Server (nanti):** MySQL 8 + podman + `php artisan serve` systemd.
- Jangan memakai port 80, 443, 8000, 8080, 8081, 3306 atau port terdaftar.
- Skema DB hanya lewat migration; data awal lewat seeder deterministik.
- Bahasa UI Indonesia; zona waktu Asia/Jakarta.
- Jangan commit `.env`, dump database, atau rahasia apa pun.

Produk & data:
- Otorisasi dicek di server (Policy/Gate/middleware), bukan hanya `@if` di Blade.
- Data absensi tidak boleh terlihat/diubah lintas kelas atau lintas peran
  (anti-IDOR).
- Satu siswa hanya boleh punya **satu** baris absensi per tanggal (unique
  `student_id` + `date`).
- Absensi hanya untuk siswa berstatus aktif pada tahun ajaran aktif.
- Wali Kelas & Guru Piket hanya untuk kelas yang dipetakan kepadanya; Admin
  dan Kepala Sekolah mengikuti aturan di atas.
- Data historis tidak dihapus; koreksi dicatat di tabel audit (siapa, kapan,
  nilai lama → baru).
- Import Excel wajib memakai template kolom tetap: `NISN`, `Nama`, `Kelas`,
  `Jenis Kelamin`; baris gagal dilaporkan tanpa membatalkan baris yang valid.
- Versi ini **tidak** mencakup: aplikasi mobile native, WA/SMS gateway,
  pembayaran, jadwal pelajaran, dan nilai akademik.

Kualitas:
- Mobile-first; guru piket harus bisa mengisi 1 kelas dari HP dengan minim klik.
- Setiap list wajib pagination, pencarian, dan empty state.
- Validasi server-side dengan pesan Indonesia; error tidak membocorkan stack trace.
- `php artisan test` wajib hijau sebelum fase dinyatakan selesai.

## 5. TOOLS

Kamu boleh memakai:
- **Laptop lokal** untuk semua pengembangan: `~/Work/sias6`, podman
  `php:8.4-cli` + `composer:2`, SQLite, port `9341+`. Script:
  `bin/new-app.sh`, `bin/serve.sh`, `bin/stop.sh`, `bin/artisan.sh`,
  `bin/composer.sh`, `bin/status.sh`, `bin/logs.sh`, `bin/test.sh`.
- SSH `debian6` (user `exam`) **hanya saat deploy**: baca referensi, buat wadah
  server (`bin/new-app.sh --server`), kirim kode (`bin/deploy.sh`), backup,
  `systemctl --user`. Password sudo ada di
  `~/.config/laravel-skill/debian6.env` (jangan pernah ditulis ke kode/log).
- Skill `laravel-webapp` di `~/Work/skill-agent-laravel` dan referensinya.
- Aplikasi referensi `/home/exam/sikoku6` dan `/var/www/pembiasaan` (baca lewat
  SSH; jangan mengedit/menjalankannya untuk eksperimen).
- Paket: `phpoffice/phpspreadsheet` (Excel), `barryvdh/laravel-dompdf` (PDF),
  `laravel/pint`, `phpunit`. Tambah paket lain hanya bila perlu dan jelaskan.
- Perintah operasional server: `bin/status.sh --server`, `bin/logs.sh <app>
  --server`, `bin/test.sh <app> --server`, `bin/backup-db.sh <app>`.

Kamu **tidak boleh**:
- Membuat aplikasi ini langsung di server tanpa permintaan eksplisit.
- Menyentuh container/volume/database aplikasi lain.
- Menjalankan `podman system prune`, `rm -rf` pada direktori aplikasi lain,
  atau migrasi destruktif tanpa backup + persetujuan.
- Mengubah konfigurasi global server (nginx default, php.ini global, firewall)
  tanpa izin eksplisit.

## 6. DONE WHEN

Fungsi:
- [ ] Admin bisa membuat tahun ajaran, rombel, memetakan wali kelas & guru piket.
- [ ] Import siswa dari Excel berjalan; baris gagal dilaporkan; data valid masuk.
- [ ] Guru Piket bisa mengisi absensi kelasnya untuk hari ini dan ≤ 7 hari lalu.
- [ ] Wali Kelas melihat rekap harian/bulanan kelasnya dan mencetaknya.
- [ ] Kepala Sekolah melihat rekap seluruh sekolah (read-only).
- [ ] Tidak ada akses lintas kelas/peran lewat URL langsung (diuji dengan 403).
- [ ] Validasi menolak absensi ganda dan tanggal di luar tahun ajaran aktif.

Teknis:
- [ ] `php artisan migrate:fresh --seed` sukses dari nol (lokal).
- [ ] `php artisan test` hijau; tes mencakup auth, otorisasi per kelas, absensi
      ganda, import Excel, dan rekap.
- [ ] `php artisan route:list` tidak error; tidak ada route duplikat.
- [ ] `./bin/status.sh sias6` → server dev aktif, HTTP 200.
- [ ] Tidak ada N+1 parah di rekap (pakai `with()`, agregasi, pagination).
- [ ] Migrasi diuji ulang di server MySQL sebelum dinyatakan selesai.

Operasional & dokumen:
- [ ] `.env.example` lengkap; `.env` asli tidak masuk git.
- [ ] `docs/KONTRAK.md`, `README.md`, dan kredensial awal terdokumentasi.
- [ ] Port lokal tercatat di `config/ports.local.tsv`.
- [ ] Setelah deploy: port server tercatat di `config/ports.tsv` dan daftar
      aplikasi server.
- [ ] Backup (SQLite lokal / MySQL server) berhasil dibuat; restore diuji.
- [ ] Tidak ada TODO kritis atau fitur setengah jadi yang disembunyikan.

## Rencana fase (usulan, agent boleh memperbaiki dengan alasan)

- **Fase 1 — Fondasi:** instalasi, auth, role/peran, layout, audit dasar,
  migration awal, seeder admin. Tes login + akses peran.
- **Fase 2 — Master data:** tahun ajaran, rombel, siswa, akun guru, pemetaan
  wali kelas/guru piket, import Excel siswa + laporan gagal.
- **Fase 3 — Inti:** absensi harian per kelas, koreksi ≤ 7 hari, rekap harian
  dan bulanan, penandaan siswa belum diabsen.
- **Fase 4 — Laporan & UAT:** rekap sekolah, export Excel, cetak PDF, uji
  peran/IDOR, dokumentasi, persiapan deploy.

## Yang harus kamu lakukan sekarang

1. Ulangi pemahaman dalam 10 baris: tujuan, peran, data utama, batasan.
2. Ajukan maksimal 5 pertanyaan yang benar-benar memblokir; jangan menebak.
3. Usulkan model data awal (tabel + relasi + index/unique) dan konfirmasi fase.
4. Simpan kontrak final ke `~/Work/sias6/docs/KONTRAK.md`.
5. Mulai **Fase 1 saja**; laporkan file yang berubah, hasil `./bin/test.sh`,
   dan langkah berikutnya.

## 7. CATATAN IMPLEMENTASI (LOKAL)

Keputusan teknis yang menyimpang dari daftar awal, dengan alasan:

- **Excel memakai `openspout/openspout`**, bukan `phpoffice/phpspreadsheet`.
  Image PHP standar tidak punya `ext-zip`/`ext-gd`; openspout lebih ringan dan
  sudah dipakai untuk import. Image lokal `laravel-webapp-php:8.4`
  (`./bin/build-php-image.sh`) menyediakan `zip` + `gd` bila diperlukan.
- **Cetak memakai `barryvdh/laravel-dompdf` v3.1** untuk PDF rekap sekolah;
  halaman rekap di layar tetap memakai CSS biasa.
- **Zona waktu** `Asia/Jakarta` via `APP_TIMEZONE` (default di `config/app.php`).
- **Filter status** pada rekap sekolah menampilkan ringkasan per kelas dan
  rincian baris berstatus tersebut (dipaginasi) serta lembar kedua di Excel.
- **Backup lokal** berupa salinan `database/database.sqlite` yang di-gzip ke
  `backups/` (bukan `bin/backup-db.sh` yang khusus MySQL server).
- **Tema tampilan** memakai atribut `data-theme` pada `<html>` + variabel CSS
  (Terang/Gelap/Hijau/Sepia), disimpan di `localStorage` (`sias6-theme`);
  default mengikuti `prefers-color-scheme`. Script kecil di `<head>` mencegah
  kedip tema, dan PDF/Excel tidak terpengaruh karena punya gaya sendiri.

Status DONE WHEN (lokal, Fase 4):

- [x] Admin membuat tahun ajaran/rombel dan memetakan wali kelas & guru piket.
- [x] Import siswa dari Excel; baris gagal dilaporkan; data valid masuk.
- [x] Guru Piket mengisi absensi kelasnya hari ini dan ≤ 7 hari lalu.
- [x] Wali Kelas melihat rekap harian/bulanan kelasnya dan mencetaknya.
- [x] Kepala Sekolah melihat rekap seluruh sekolah (read-only).
- [x] Tidak ada akses lintas kelas/peran lewat URL langsung (diuji 403).
- [x] Validasi menolak absensi ganda dan tanggal di luar ketentuan.
- [x] `migrate:fresh --seed` sukses dari nol (lokal).
- [x] `php artisan test` hijau; route:list tanpa error/duplikat.
- [x] `./bin/status.sh sias6` aktif dan HTTP 200.
- [x] Rekap memakai agregasi/`with()`; rincian dipaginasi.
- [x] `.env.example` lengkap; `.env` tidak masuk git.
- [x] `docs/KONTRAK.md`, `README.md`, kredensial awal terdokumentasi.
- [x] Port lokal tercatat di `config/ports.local.tsv`.
- [x] Backup SQLite lokal dibuat.
- [ ] Migrasi diuji ulang di server MySQL (menunggu Fase 5/deploy).
- [ ] Port server & daftar aplikasi server (menunggu Fase 5/deploy).
