# STATUS — sias6 (SIAS6)

Diperbarui: 2026-12-08
Fase aktif: 3 — absensi harian & rekap (belum mulai)
Selesai:
- Fase 0: scaffold lokal (Laravel 13, SQLite, admin, tes bawaan)
- Fase 1: auth manual, role 4 peran, middleware `role`, layout mobile-first,
  dashboard per peran, seeder akun contoh
- Fase 2: master data (tahun ajaran, semester, rombel, siswa, guru),
  pemetaan wali kelas & guru piket, import Excel siswa (openspout),
  laporan baris gagal, template, seeder contoh
Berikutnya: Fase 3 — absensi harian & rekap
Prompt fase: ~/Work/skill-agent-laravel/prompts/sias6/fase-3.md
Keputusan penting:
- Satu role per user; data historis tidak dihapus (status aktif/nonaktif)
- Satu siswa hanya satu rombel per tahun ajaran; pindah = lepas rombel lama
- Import pakai openspout (bukan phpspreadsheet) karena butuh ext-zip/gd;
  jalankan `./bin/build-php-image.sh` sekali agar image lokal dipakai
Tes terakhir: 30 lulus (169 assertion), Pint bersih
Blocker: —

Aturan: maksimal 40 baris. Timpa isinya setiap akhir fase, jangan menambah
histori. Detail panjang masuk `docs/KONTRAK.md` atau commit message.
