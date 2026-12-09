# STATUS — sias6 (SIAS6)

Diperbarui: 2026-12-09
Fase aktif: Pasca-Fase 5 — P0 sudah live di server; operasional akun
Selesai:
- Fase 0–1: scaffold lokal (Laravel 13, SQLite), auth manual, role 4 peran,
  middleware `role`, layout mobile-first, dashboard per peran, seeder akun
- Fase 2: master data (tahun ajaran, semester, rombel, siswa, guru), pemetaan
  wali kelas & guru piket, import Excel siswa (openspout), laporan gagal,
  template, seeder contoh
- Fase 3: absensi harian (5 status + catatan, unique siswa+tanggal), audit
  perubahan status, hari libur, policy per peran, batas 7 hari, rekap harian +
  bulanan, tombol semua hadir
- Fase 4: rekap sekolah (filter bulan/rombel/status + rincian), export Excel,
  cetak PDF (dompdf), dashboard ringkas, UAT per peran + IDOR, backup SQLite
- Pasca-Fase 4: tema Terang/Gelap/Hijau/Ungu/Sepia (ikuti sistem), token CSS, AA;
  data TA 2026/2027: 1.491 siswa di 34 rombel; 6 NISN TMP-* menunggu koreksi
- P0: manajemen pengguna 4 peran (+penugasan piket pilih-semua, reset password,
  hapus terjaga), profil saya + ganti password, profil sekolah (logo), rekap siswa,
  modernisasi Fase A+B (ikon, login 2 kolom, sidebar+drawer), tombol sakti absensi, grafik laporan
- Fase 5: deploy debian6 (lite) — web 9341, phpMyAdmin 9342, MySQL 9343 loopback;
  migrasi dari kosong, tes server 64 lulus, roster nyata ter-import, backup teruji
Berikutnya: buat akun piket/wali/kepala sungguhan di server (menu Pengguna),
ganti password admin via Profil Saya, koreksi 6 NISN TMP-*, backup berkala
Keputusan penting: satu role per user; data historis tidak dihapus (nonaktif)
- Satu siswa hanya satu rombel per tahun ajaran; pindah = lepas rombel lama
- Excel pakai openspout; PDF pakai barryvdh/laravel-dompdf
- Absensi: guru_piket hanya rombel yang dipetakan, bebas jam untuk hari ini
  dan maks 7 hari ke belakang; admin bebas; wali/kepala baca; koreksi diaudit
- Batas 7 hari, masa depan, akhir pekan, dan hari libur tetap berlaku; zona
  waktu `Asia/Jakarta`; rekap memakai agregasi + pagination
- Tema di `localStorage` (`sias6-theme`), default ikuti `prefers-color-scheme`;
  tanpa migration; PDF tetap bergaya terang
- Server: profil lite (php artisan serve + podman MySQL), composer --no-dev
Tes terakhir: lokal 102 lulus (484 assertion), Pint bersih, laravel.log kosong
Backup: lokal backups/sias6-*-pre-*.sqlite.gz; server ~/backups/sias6-*.sql.gz
Blocker: —

Aturan: maksimal 40 baris. Timpa isinya setiap akhir fase, jangan menambah
histori. Detail panjang masuk `docs/KONTRAK.md` atau commit message.
