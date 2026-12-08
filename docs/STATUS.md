# STATUS — sias6 (SIAS6)

Diperbarui: 2026-12-08
Fase aktif: 4 — laporan, export, dan UAT (belum mulai)
Selesai:
- Fase 0: scaffold lokal (Laravel 13, SQLite, admin, tes bawaan)
- Fase 1: auth manual, role 4 peran, middleware `role`, layout mobile-first,
  dashboard per peran, seeder akun contoh
- Fase 2: master data (tahun ajaran, semester, rombel, siswa, guru),
  pemetaan wali kelas & guru piket, import Excel siswa (openspout),
  laporan baris gagal, template, seeder contoh
- Fase 3: absensi harian (5 status + catatan, unique siswa+tanggal),
  audit perubahan status, hari libur, policy per peran, batas 7 hari &
  09.00, rekap harian + bulanan, tombol semua hadir
Berikutnya: Fase 4 — laporan, export, dan UAT
Prompt fase: ~/Work/skill-agent-laravel/prompts/sias6/fase-4.md
Keputusan penting:
- Satu role per user; data historis tidak dihapus (status aktif/nonaktif)
- Satu siswa hanya satu rombel per tahun ajaran; pindah = lepas rombel lama
- Import pakai openspout (bukan phpspreadsheet) karena butuh ext-zip/gd;
  jalankan `./bin/build-php-image.sh` sekali agar image lokal dipakai
- Absensi: guru_piket hanya rombel yang dipetakan, hari ini sebelum 09.00
  atau maks 7 hari ke belakang; admin bebas; wali kepala hanya baca
- Zona waktu aplikasi `Asia/Jakarta` (bisa dioverride APP_TIMEZONE)
Tes terakhir: 46 lulus (233 assertion), Pint bersih
Blocker: —

Aturan: maksimal 40 baris. Timpa isinya setiap akhir fase, jangan menambah
histori. Detail panjang masuk `docs/KONTRAK.md` atau commit message.
