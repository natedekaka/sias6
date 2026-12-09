# SIAS6 — Sistem Informasi Absensi Siswa

Aplikasi absensi harian siswa untuk **SMA Negeri 6 Cimahi**. Dibangun dengan
**Laravel 13 + Blade**, database SQLite (default) atau MySQL 8, dan seluruh
antarmuka berbahasa Indonesia.

Fokus aplikasi: input absensi cepat per rombel, rekap yang bisa dipertanggungjawabkan,
serta pembatasan akses yang ketat per peran (anti-IDOR).

## Fitur

- **4 peran**: admin, guru piket, wali kelas, kepala sekolah.
- **Master data**: tahun ajaran, semester, rombel, siswa, pemetaan wali kelas
  & guru piket.
- **Manajemen pengguna** (khusus admin): tambah/edit akun keempat peran,
  reset password, aktif/nonaktifkan (hapus permanen hanya bila akun belum
  dipakai dan tanpa penugasan), plus penugasan wali/piket dari form akun.
- **Profil saya**: semua pengguna dapat mengubah nama/NIP/email (ganti email
  wajib password lama) dan mengganti password sendiri.
- **Profil sekolah**: identitas sekolah & kepala sekolah diatur admin, logo
  dapat diunggah/diganti/dihapus; tampil di topbar, login, dan kop PDF.
- **Import siswa dari Excel** (`.xlsx`, kolom `NISN, Nama, Kelas, Jenis Kelamin`)
  dengan laporan baris gagal; template bisa diunduh dari aplikasi.
- **Absensi harian** per rombel: Hadir, Terlambat, Sakit, Izin, Alpa + catatan.
  Satu baris per siswa per tanggal; koreksi status dicatat di tabel audit.
- **Rekap harian & bulanan**, rekap seluruh sekolah dengan filter bulan,
  rombel, dan status, dilengkapi grafik komposisi status dan kehadiran
  harian di tampilan web.
- **Rekap per siswa**: cari nama/NISN pada rombel yang berhak dilihat,
  atur rentang tanggal bebas, lihat total per status, persentase, dan
  rincian tanggal + catatan (piket sesuai rombel assigned, wali sesuai
  rombel binaan).
- **Export Excel** (openspout) dan **cetak PDF** (dompdf) untuk rekap sekolah.
- **Dashboard**: kehadiran hari ini, kelas yang belum diabsen, siswa Alpa
  terbanyak, dan tautan cepat ke absensi.
- **Hari libur**: tanggal libur tidak bisa diisi absensi.
- **5 tema tampilan**: Terang, Gelap, Hijau, Ungu, Sepia, plus opsi "Ikuti sistem";
  pilihan disimpan di perangkat (localStorage).

## Peran dan hak akses

| Peran | Hak akses |
|---|---|
| **Admin** | Semua master data, absensi semua rombel/tanggal, hari libur, laporan & export |
| **Guru Piket** | Absensi rombel yang dipetakan, hari ini dan maksimal 7 hari ke belakang |
| **Wali Kelas** | Melihat absensi & rekap kelasnya, mencetak PDF (read-only) |
| **Kepala Sekolah** | Melihat absensi & rekap seluruh sekolah, export/PDF (read-only) |

Aturan penting:

- Guru piket **boleh mengisi kapan saja** pada hari sekolah (tidak dibatasi jam
  09.00), tetapi hanya untuk hari ini dan maksimal **7 hari ke belakang**.
- Tanggal masa depan, Sabtu/Minggu, dan hari libur tidak dapat diisi.
- Wali kelas dan kepala sekolah hanya bisa membaca.
- Setiap perubahan status absensi dicatat di `attendance_audits`
  (siapa, kapan, status lama → baru).
- Zona waktu aplikasi: `Asia/Jakarta`.

## Persyaratan

- **PHP 8.3+** dengan ekstensi: `mbstring`, `openssl`, `pdo_sqlite` (atau
  `pdo_mysql`), `zip`, `gd`, `dom`, `xml`, `fileinfo`, `curl`.
- **Composer 2**.
- SQLite (bawaan, tanpa server) atau MySQL 8.
- Tidak perlu Node.js/npm — aset CSS disajikan langsung dari `public/`.

## Instalasi (lokal)

```bash
git clone https://github.com/natedekaka/sias6.git
cd sias6

composer install
cp .env.example .env
php artisan key:generate

# SQLite: buat file database kosong
touch database/database.sqlite

php artisan migrate --seed
php artisan serve
```

Buka **http://127.0.0.1:8000**.

Jika ingin memakai MySQL, ubah `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sias6
DB_USERNAME=sias6
DB_PASSWORD=rahasia
```

lalu jalankan `php artisan migrate --seed`.

### Akun contoh

`migrate --seed` membuat data contoh (2 rombel, 10 siswa, 2 guru) dan akun:

| Peran | Email | Password |
|---|---|---|
| Administrator | `admin@sias6.local` | `Admin#12345` |
| Guru Piket | `piket@sias6.local` | `password` |
| Wali Kelas | `wali@sias6.local` | `password` |
| Kepala Sekolah | `kepala@sias6.local` | `password` |

> **Penting:** akun dan siswa di atas hanya data demo. Ganti password sebelum
> dipakai sungguhan, dan jangan menjalankan seeder demo di server produksi.

## Menjalankan tes

```bash
php artisan test
```

Tes mencakup login/role, master data, import Excel, aturan waktu absensi,
audit, rekap, export, PDF, akses lintas rombel (403), dan tema.

## Produksi (ringkas)

1. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domain.sekolah`,
   dan `APP_KEY` baru (`php artisan key:generate`).
2. Siapkan MySQL 8 dan user database khusus aplikasi.
3. Jalankan `php artisan migrate --force` (tanpa `--seed` untuk data nyata).
4. Arahkan document root web server ke folder `public/`.
5. Aktifkan HTTPS, lalu `php artisan optimize`.
6. Ganti semua password akun contoh; buat akun admin sungguhan.

## Backup

SQLite cukup menyalin file database (aplikasi boleh dihentikan sebentar agar
konsisten):

```bash
cp database/database.sqlite \
   backups/sias6-$(date +%Y%m%d-%H%M).sqlite
gzip -f backups/sias6-*.sqlite
```

Untuk MySQL gunakan `mysqldump`. Folder `backups/` dan `*.sqlite` sudah
diabaikan git.

## Tema tampilan

Pemilih tema ada di topbar (termasuk halaman login). Pilihan disimpan di
`localStorage` dengan kunci `sias6-theme`; opsi "Ikuti sistem" mengikuti
`prefers-color-scheme`. PDF dan export Excel tidak terpengaruh tema.

## Struktur singkat

```
app/Http/Controllers/   controller per fitur (master data, absensi, laporan)
app/Policies/           otorisasi per peran & kepemilikan rombel
app/Services/           logika rekap, export, absensi
database/migrations/    skema; database/seeders/ data contoh
resources/views/        Blade (layout, auth, admin, absensi, laporan)
public/css/app.css      seluruh gaya + token 5 tema
docs/                   kontrak kebutuhan dan status pengembangan
```

## Dokumen

- `docs/KONTRAK.md` — kontrak kebutuhan, aturan bisnis, keputusan teknis.
- `docs/STATUS.md` — fase pengembangan dan status tes.
- `AGENTS.md` — aturan kerja kontributor/agent.

## Lisensi

Belum ditetapkan. Hubungi pemilik repositori untuk penggunaan di luar
lingkungan SMA Negeri 6 Cimahi.
