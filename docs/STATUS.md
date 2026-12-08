# STATUS — sias6 (SIAS6)

Diperbarui: 2026-12-08
Fase aktif: 5 — selesai (deploy server debian6, live)
Selesai:
- Fase 0: scaffold lokal (Laravel 13, SQLite, admin, tes bawaan)
- Fase 1: auth manual, role 4 peran, middleware `role`, layout mobile-first,
  dashboard per peran, seeder akun contoh
- Fase 2: master data (tahun ajaran, semester, rombel, siswa, guru), pemetaan
  wali kelas & guru piket, import Excel siswa (openspout), laporan gagal,
  template, seeder contoh
- Fase 3: absensi harian (5 status + catatan, unique siswa+tanggal), audit
  perubahan status, hari libur, policy per peran, batas 7 hari, rekap harian +
  bulanan, tombol semua hadir
- Fase 4: rekap sekolah (filter bulan/rombel/status + rincian), export Excel,
  cetak PDF (dompdf), dashboard ringkas, UAT per peran + IDOR, backup SQLite
- Pasca-Fase 4: tema Terang/Gelap/Hijau/Sepia (ikuti sistem), token CSS, AA;
  data TA 2026/2027: 1.491 siswa di 34 rombel; 6 NISN TMP-* menunggu koreksi
- Fase 5: deploy debian6 (lite) — web 9341, phpMyAdmin 9342, MySQL 9343
  loopback; migrasi dari kosong, tes server 64 lulus, roster nyata ter-import,
  backup MySQL + restore teruji; live di http://debian6-1:9341 (Tailnet)
Berikutnya: operasional — ganti password admin server, buat akun
piket/wali/kepala sungguhan, koreksi 6 NISN TMP-*, backup MySQL berkala
Prompt fase: ~/Work/skill-agent-laravel/prompts/sias6/fase-5-deploy.md
Keputusan penting:
- Satu role per user; data historis tidak dihapus (status aktif/nonaktif)
- Satu siswa hanya satu rombel per tahun ajaran; pindah = lepas rombel lama
- Excel pakai openspout; PDF pakai barryvdh/laravel-dompdf
- Absensi: guru_piket hanya rombel yang dipetakan, bebas jam untuk hari ini
  dan maks 7 hari ke belakang; admin bebas; wali/kepala baca; koreksi diaudit
- Batas 7 hari, masa depan, akhir pekan, dan hari libur tetap berlaku; zona
  waktu `Asia/Jakarta`; rekap memakai agregasi + pagination
- Tema di `localStorage` (`sias6-theme`), default ikuti `prefers-color-scheme`;
  tanpa migration; PDF tetap bergaya terang
- Server: profil lite (php artisan serve + podman MySQL), composer --no-dev,
  `php8.4-sqlite3` terpasang agar `test.sh --server` bisa jalan
Tes terakhir: lokal & server 64 lulus (311 assertion), Pint bersih
Backup: lokal backups/sias6-*-pre-*.sqlite.gz; server
/home/exam/backups/sias6-20261208-1400.sql.gz (restore teruji)
Blocker: —

Aturan: maksimal 40 baris. Timpa isinya setiap akhir fase, jangan menambah
histori. Detail panjang masuk `docs/KONTRAK.md` atau commit message.
