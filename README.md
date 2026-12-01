# Rapor Digital SMK

Sistem rapor digital untuk **SMK IT AL-ABROR** (tingkat SMK, Kelas X/XI/XII), meniru alur Rapor Digital Madrasah (RDM): guru mengisi nilai Kurikulum Merdeka, wali kelas memantau kelengkapan upload nilai dan mencetak rapor.

## Peran pengguna

- **Admin** — mengatur semua data master: data guru, data siswa, data kelas, mata pelajaran, tahun ajaran/semester, dan menetapkan wali kelas.
- **Guru** — mengisi nilai per mata pelajaran yang diampu (menu mapel → dropdown kelas): bobot Sumatif/SAS, nilai Sumatif per TP (input manual atau upload Excel), nilai SAS, lalu **Kirim** (nilai terkunci; hanya admin yang bisa membuka kembali, dengan alasan).
- **Wali Kelas** — memantau guru/mapel yang belum upload nilai di kelasnya dan melihat rekap nilai semua mapel. **Cetak Rapor terkunci sampai semua mapel kelas itu sudah upload nilai.**

## Stack

| Bagian | Teknologi |
|---|---|
| Backend / API | Laravel (PHP >= 8.2), API-only, Laravel Sanctum (token) |
| Database | PostgreSQL |
| Frontend | Next.js (App Router) + TypeScript + Tailwind CSS |
| Editor teks | Quill.js — untuk Capaian Kompetensi & catatan (bukan tabel) |

Semua API di bawah prefix `/api/v1`. Format respons mengikuti dokumen rancangan Bab 8: sukses `{ "data": ..., "meta": { ... } }`, error `{ "message": "...", "errors": { ... } }` (tanpa field `success`).

## Struktur repo

```
rapor-digital-smk/
  backend/     Laravel (dibuat pada Fase 0)
  frontend/    Next.js (dibuat pada Fase 0)
  docs/        dokumen rancangan & prompt per fase
  .devcontainer/  konfigurasi GitHub Codespaces
```

## Acuan utama

- `docs/rancangan-database-api.pdf` — **Rancangan Database & API Rapor Digital SMK** (17 tabel PostgreSQL, skema API, rumus nilai, roadmap 6 fase). File PDF ini diupload manual lewat web GitHub ke folder `docs/` — lihat `docs/README.md`.
- `docs/prompt-fase-0-1.md` — prompt siap tempel untuk agen AI per fase.
- Mockup tampilan (login + dashboard Admin/Guru/Wali Kelas) dibuat di Muse dan menjadi acuan layout frontend.

## Cara kerja di repo ini (Codespaces)

Repo ini dikembangkan langsung di GitHub lewat **GitHub Codespaces** (editor VS Code di browser + terminal Linux), supaya tidak perlu install PHP/Composer/Node/PostgreSQL di Windows. Langkah lengkapnya ada di **PANDUAN-CODESPACES.md**.

Ringkasnya:

1. Buka repo → tombol **Code** → tab **Codespaces** → **Create codespace on main**.
2. Di terminal Codespace, jalankan PostgreSQL lewat Docker (perintah ada di panduan).
3. Kerjakan **Fase 0** (fondasi), berhenti dan cek hasilnya, baru lanjut **Fase 1** (migration 17 tabel, model, seeder, login Sanctum).

## Roadmap

1. **Fase 0** — Fondasi monorepo, konfigurasi PostgreSQL, Sanctum, CORS, endpoint health, halaman placeholder.
2. **Fase 1** — Migration 17 tabel, model & relasi, factory, seeder, login dengan konteks Tahun Ajaran + Semester.
3. Fase berikutnya — data master admin, penilaian guru, pantau upload & cetak rapor wali kelas (mengikuti dokumen rancangan).
