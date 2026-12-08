# STATUS — sias6 (SIAS6)

Diperbarui: 2026-12-08
Fase aktif: 5 — deploy server (belum dimulai; hanya bila diminta)
Selesai:
- Fase 0: scaffold lokal (Laravel 13, SQLite, admin, tes bawaan)
- Fase 1: auth manual, role 4 peran, middleware `role`, layout mobile-first,
  dashboard per peran, seeder akun contoh
- Fase 2: master data (tahun ajaran, semester, rombel, siswa, guru),
  pemetaan wali kelas & guru piket, import Excel siswa (openspout),
  laporan baris gagal, template, seeder contoh
- Fase 3: absensi harian (5 status + catatan, unique siswa+tanggal),
  audit perubahan status, hari libur, policy per peran, batas 7 hari,
  rekap harian + bulanan, tombol semua hadir
- Fase 4: rekap sekolah (filter bulan/rombel/status + rincian), export Excel
  (openspout), cetak PDF (dompdf), dashboard ringkas (kehadiran hari ini,
  kelas belum diabsen, Alpa terbanyak), UAT per peran + IDOR, backup SQLite
- Tambahan pasca-Fase 4: pemilih tema (Terang/Gelap/Hijau/Sepia, ikuti
  sistem) dengan token warna CSS; seluruh teks lolos kontras WCAG AA
Berikutnya: Fase 5 — deploy ke server debian6 (MySQL 8), hanya bila diminta
Prompt fase: ~/Work/skill-agent-laravel/prompts/sias6/fase-5-deploy.md
Keputusan penting:
- Satu role per user; data historis tidak dihapus (status aktif/nonaktif)
- Satu siswa hanya satu rombel per tahun ajaran; pindah = lepas rombel lama
- Excel pakai openspout; PDF pakai barryvdh/laravel-dompdf; image PHP lokal
  `laravel-webapp-php:8.4` menyediakan zip+gd (jalankan build sekali)
- Absensi: guru_piket hanya rombel yang dipetakan, boleh mengisi kapan saja
  untuk hari ini dan maks 7 hari ke belakang; admin bebas; wali kepala hanya
  baca; koreksi dicatat di audit
- Jam pengisian tidak lagi dibatasi 09.00 (keputusan pemilik aplikasi); batas
  tanggal 7 hari, masa depan, akhir pekan, dan hari libur tetap berlaku
- Zona waktu aplikasi `Asia/Jakarta`; rekap memakai agregasi + pagination
- Tema disimpan di `localStorage` (`sias6-theme`), default ikuti
  `prefers-color-scheme`; tidak perlu migration; PDF tetap bergaya terang
Tes terakhir: 59 lulus (289 assertion), Pint bersih, laravel.log kosong
Backup: backups/sias6-*-pre-fase4.sqlite.gz dan backup pasca-fresh-seed
Blocker: —

Aturan: maksimal 40 baris. Timpa isinya setiap akhir fase, jangan menambah
histori. Detail panjang masuk `docs/KONTRAK.md` atau commit message.
