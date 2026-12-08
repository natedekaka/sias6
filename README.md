# SIAS6 — Sistem Informasi Absensi Siswa

Aplikasi absensi harian untuk SMA Negeri 6 Cimahi. Laravel 13 + Blade +
SQLite (lokal). UI dan pesan dalam Bahasa Indonesia.

## Fitur

- Autentikasi manual dengan 4 peran: `admin`, `guru_piket`, `wali_kelas`,
  `kepala_sekolah`.
- Master data: tahun ajaran, semester, rombel, siswa, akun guru, pemetaan
  wali kelas & guru piket.
- Import siswa dari Excel (`.xlsx`, template `NISN, Nama, Kelas, Jenis
  Kelamin`) dengan laporan baris gagal.
- Absensi harian per rombel: Hadir, Terlambat, Sakit, Izin, Alpa + catatan.
  Satu baris per siswa per tanggal; koreksi status dicatat di tabel audit.
- Aturan waktu: guru piket boleh mengisi kapan saja untuk hari ini dan
  maksimal 7 hari ke belakang; admin bebas; Sabtu/Minggu/hari libur tidak
  dihitung; koreksi tercatat di audit.
- Rekap harian, rekap bulanan per siswa, rekap seluruh sekolah (filter bulan,
  rombel, status), export Excel, dan cetak PDF.
- Dashboard: kehadiran hari ini, kelas belum diabsen, siswa Alpa terbanyak.
- Tema tampilan: Terang, Gelap, Hijau, Sepia; opsi ikuti sistem; pilihan
  disimpan di perangkat (localStorage), tersedia di halaman login dan topbar.

## Menjalankan di laptop

Pengembangan memakai skill `~/Work/skill-agent-laravel` (PHP 8.4 + Composer
lewat Podman, tanpa PHP native).

```bash
cd ~/Work/skill-agent-laravel
./bin/serve.sh sias6            # http://127.0.0.1:9341
./bin/status.sh
./bin/test.sh sias6
./bin/stop.sh sias6
```

Import/export Excel butuh ekstensi `zip` + `gd`; sekali saja jalankan
`./bin/build-php-image.sh` agar image lokal `laravel-webapp-php:8.4` dipakai.

## Akun contoh (lokal)

| Peran | Email | Password |
|---|---|---|
| Administrator | `admin@sias6.local` | `Admin#12345` |
| Guru Piket | `piket@sias6.local` | `password` |
| Wali Kelas | `wali@sias6.local` | `password` |
| Kepala Sekolah | `kepala@sias6.local` | `password` |

Password hanya untuk data contoh lokal; wajib diganti sebelum deploy.

## Perintah Artisan

```bash
./bin/artisan.sh sias6 migrate --force
./bin/artisan.sh sias6 migrate:fresh --seed   # lokal saja, menghapus data
./bin/artisan.sh sias6 db:seed
./bin/artisan.sh sias6 route:list
```

## Backup SQLite

```bash
mkdir -p ~/Work/sias6/backups
cp ~/Work/sias6/database/database.sqlite \
   ~/Work/sias6/backups/sias6-$(date +%Y%m%d-%H%M).sqlite
gzip -f ~/Work/sias6/backups/sias6-*.sqlite
```

Folder `backups/` dan file `*.sqlite` tidak masuk git.

## Dokumen

- `docs/KONTRAK.md` — kontrak kebutuhan, aturan, dan DONE WHEN.
- `docs/STATUS.md` — fase aktif dan langkah berikutnya (maks 40 baris).
- `AGENTS.md` — aturan kerja agent.

## Deploy

Belum dilakukan. Deploy ke server `debian6` (MySQL 8, podman rootless) hanya
setelah Fase 4 selesai dan diminta (Fase 5).
