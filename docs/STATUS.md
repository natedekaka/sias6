# STATUS — sias6 (SIAS6)

Diperbarui: 2026-12-07
Fase aktif: 2 — Master data (belum mulai)
Selesai:
- Fase 0: scaffold lokal (Laravel 13, SQLite, admin, tes bawaan)
- Fase 1: auth manual, role 4 peran, middleware `role`, layout mobile-first,
  dashboard per peran, seeder akun contoh, 12 tes fitur
Berikutnya: Fase 2 — master data + import Excel siswa
Prompt fase: ~/Work/skill-agent-laravel/prompts/sias6/fase-2.md
Keputusan penting: satu role per user; pemetaan wali/piket di Fase 2;
akun contoh lokal (piket/wali/kepala) memakai password dari `UserSeeder`
Tes terakhir: 12 lulus (46 assertion), Pint bersih
Blocker: —

Aturan: maksimal 40 baris. Timpa isinya setiap akhir fase, jangan menambah
histori. Detail panjang masuk `docs/KONTRAK.md` atau commit message.
