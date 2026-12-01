"use client";

import { useState } from "react";

const FITUR = [
  { judul: "Rapor Digital", isi: "Nilai Kurikulum Merdeka terhitung otomatis" },
  { judul: "Data Peserta Didik", isi: "Data siswa Kelas X, XI, dan XII terpusat" },
  { judul: "Analisis Perkembangan", isi: "Rekap nilai dan capaian kompetensi per siswa" },
  { judul: "Aman & Terpercaya", isi: "Nilai terkunci setelah dikirim, perubahan tercatat" },
];

/**
 * Halaman login meniru mockup Rapor Digital SMK (pola RDM):
 * panel branding kiri + form kanan (Username/NUPTK, password dengan
 * tombol lihat, Tahun Ajaran, Semester, tombol Login).
 * Fase 0: form belum terhubung ke API — login Sanctum dikerjakan Fase 1.
 */
export default function LoginPage() {
  const [lihatPassword, setLihatPassword] = useState(false);
  const [info, setInfo] = useState<string | null>(null);

  return (
    <div className="flex min-h-screen bg-slate-100">
      {/* Panel branding */}
      <div className="hidden w-1/2 flex-col justify-center bg-gradient-to-br from-emerald-900 via-emerald-800 to-teal-700 px-12 text-white lg:flex">
        <p className="text-sm font-semibold uppercase tracking-widest text-emerald-200">
          SMK IT AL-ABROR
        </p>
        <h1 className="mt-3 text-4xl font-bold leading-tight">
          Sistem Rapor Digital SMK yang Modern
        </h1>
        <p className="mt-3 max-w-md text-emerald-100">
          Satu sistem untuk admin, guru, dan wali kelas — dari pengisian nilai
          sampai rapor siap cetak.
        </p>
        <ul className="mt-10 space-y-4">
          {FITUR.map((f) => (
            <li key={f.judul} className="flex gap-3">
              <span className="mt-1 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-white/15 text-sm">
                ✓
              </span>
              <span>
                <span className="block font-semibold">{f.judul}</span>
                <span className="text-sm text-emerald-100">{f.isi}</span>
              </span>
            </li>
          ))}
        </ul>
      </div>

      {/* Form login */}
      <div className="flex flex-1 items-center justify-center px-5 py-10">
        <form
          className="w-full max-w-md rounded-2xl bg-white p-7 shadow"
          onSubmit={(e) => {
            e.preventDefault();
            setInfo(
              "Fase 0: form ini kerangka tampilan. Login ke API (Sanctum) disambungkan pada Fase 1."
            );
          }}
        >
          <h2 className="text-2xl font-bold text-slate-900">Masuk</h2>
          <p className="mt-1 text-sm text-slate-500">
            Rapor Digital SMK — SMK IT AL-ABROR
          </p>

          <label className="mt-6 block text-sm font-medium text-slate-700">
            Username / NUPTK
            <input
              required
              autoComplete="username"
              className="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-900 outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100"
              placeholder="Masukkan username atau NUPTK"
            />
          </label>

          <label className="mt-4 block text-sm font-medium text-slate-700">
            Password
            <span className="relative mt-1 block">
              <input
                required
                type={lihatPassword ? "text" : "password"}
                autoComplete="current-password"
                className="w-full rounded-lg border border-slate-300 px-3 py-2 pr-20 text-slate-900 outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100"
                placeholder="Masukkan password"
              />
              <button
                type="button"
                onClick={() => setLihatPassword((v) => !v)}
                className="absolute right-2 top-1/2 -translate-y-1/2 rounded px-2 py-1 text-xs font-medium text-emerald-700 hover:bg-emerald-50"
              >
                {lihatPassword ? "Sembunyikan" : "Lihat"}
              </button>
            </span>
          </label>

          <div className="mt-4 grid grid-cols-2 gap-3">
            <label className="block text-sm font-medium text-slate-700">
              Tahun Ajaran
              <select
                className="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-slate-900 outline-none focus:border-emerald-600"
                defaultValue="2026/2027"
              >
                <option>2026/2027</option>
                <option>2025/2026</option>
              </select>
            </label>
            <label className="block text-sm font-medium text-slate-700">
              Semester
              <select
                className="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-slate-900 outline-none focus:border-emerald-600"
                defaultValue="Ganjil"
              >
                <option>Ganjil</option>
                <option>Genap</option>
              </select>
            </label>
          </div>

          <button
            type="submit"
            className="mt-6 w-full rounded-lg bg-blue-600 px-4 py-2.5 font-semibold text-white hover:bg-blue-700"
          >
            Login
          </button>

          {info && (
            <p className="mt-4 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800">
              {info}
            </p>
          )}

          <p className="mt-4 text-center text-sm">
            <span className="cursor-pointer text-blue-600 hover:underline">
              Lupa Password Admin?
            </span>
          </p>
        </form>
      </div>
    </div>
  );
}
